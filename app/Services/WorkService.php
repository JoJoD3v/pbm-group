<?php

namespace App\Services;

use App\Models\CustomerPacchetto;
use App\Models\Material;
use App\Models\Service;
use App\Models\Work;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Logica di creazione lavori, cambio stato e assegnazioni.
 * Condivisa tra i controller web e l'agente IA: un solo punto in cui vivono regole e transazioni.
 * Gli errori di business sono sempre ValidationException.
 */
class WorkService
{
    /** Crea un lavoro Trasporto/Smaltimento (dati nel formato del form works.create). */
    public function create(array $data): Work
    {
        Validator::make($data, [
            'tipo_lavoro' => 'required|string|max:255',
            'customer_id' => 'required|exists:customers,id',
            'nome_partenza' => 'nullable|string|max:255',
            'indirizzo_partenza' => 'nullable|string|max:255',
            'nome_destinazione' => 'required|string|max:255',
            'indirizzo_destinazione' => 'required|string|max:255',
            'data_esecuzione' => 'nullable|date',
            'costo_lavoro' => 'nullable|numeric',
            'modalita_pagamento' => 'nullable|string|max:255',
            'prezzo_materiale' => 'nullable|numeric|min:0',
            'quantita_materiale' => 'nullable|numeric|min:0',
            'iva_applicata' => 'nullable|boolean',
            'customer_pacchetto_id' => 'nullable|exists:customer_pacchetti,id',
        ])->validate();

        return DB::transaction(function () use ($data) {
            $pacchettoId = $this->pacchettoDaScalare($data);

            return Work::create(array_merge(
                $data,
                $this->datiMateriale($data),
                ['data_esecuzione' => $this->dataEsecuzione($data)],
                ['iva_applicata' => filter_var($data['iva_applicata'] ?? false, FILTER_VALIDATE_BOOLEAN)],
                $this->datiDestinazione($data),
                ['customer_pacchetto_id' => $pacchettoId],
                $pacchettoId ? ['costo_lavoro' => 0] : []
            ));
        });
    }

    /** Crea un lavoro di tipo Servizi con le sue righe servizio. */
    public function createServizi(array $data): Work
    {
        Validator::make($data, [
            'customer_id' => 'required_without:appaltatore_id|nullable|exists:customers,id',
            'appaltatore_id' => 'required_without:customer_id|nullable|exists:appaltatori,id',
            'indirizzo_destinazione' => 'nullable|string|max:255',
            'indirizzo_partenza' => 'nullable|string|max:255',
            'data_esecuzione' => 'nullable|date',
            'costo_lavoro' => 'nullable|numeric|min:0',
            'modalita_pagamento' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'servizi' => 'required|array|min:1',
            'servizi.*.service_id' => 'required|exists:services,id',
            'servizi.*.quantita' => 'required|integer|min:1',
            'servizi.*.iva_applicata' => 'nullable|boolean',
        ])->validate();

        if (! empty($data['customer_id']) && ! empty($data['appaltatore_id'])) {
            throw ValidationException::withMessages([
                'customer_id' => 'Seleziona solo Cliente oppure solo Appaltatore, non entrambi.',
            ]);
        }

        return DB::transaction(function () use ($data) {
            $costoManuale = filled($data['costo_lavoro'] ?? null) ? (float) $data['costo_lavoro'] : 0;
            $totaleServizi = 0;

            $righeServizi = [];
            foreach ($data['servizi'] as $riga) {
                $service = Service::findOrFail($riga['service_id']);
                $quantita = (int) $riga['quantita'];
                $ivaApplicata = ! empty($riga['iva_applicata']);
                $prezzoUnitario = (float) $service->prezzo_servizio;

                $subtotale = $prezzoUnitario * $quantita;
                if ($ivaApplicata) {
                    $subtotale *= 1.22;
                }
                $totaleServizi += $subtotale;

                $righeServizi[] = [
                    'service_id' => $service->id,
                    'nome_servizio' => $service->nome_servizio,
                    'prezzo_unitario' => $prezzoUnitario,
                    'quantita' => $quantita,
                    'iva_applicata' => $ivaApplicata,
                ];
            }

            $work = Work::create([
                'tipo_lavoro' => 'Servizi',
                'customer_id' => ($data['customer_id'] ?? null) ?: null,
                'appaltatore_id' => ($data['appaltatore_id'] ?? null) ?: null,
                'data_esecuzione' => $this->dataEsecuzione($data),
                'costo_lavoro' => round($totaleServizi + $costoManuale, 2),
                'modalita_pagamento' => $data['modalita_pagamento'] ?? null,
                'indirizzo_destinazione' => $data['indirizzo_destinazione'] ?? null,
                'indirizzo_partenza' => $data['indirizzo_partenza'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($righeServizi as $riga) {
                $work->servizi()->create($riga);
            }

            return $work;
        });
    }

    public function updateStatus(Work $work, string $status): void
    {
        Validator::make(['status_lavoro' => $status], [
            'status_lavoro' => 'required|in:'.implode(',', Work::STATUSES),
        ])->validate();

        // Riattivare un lavoro annullato riconsuma un viaggio del pacchetto
        $riattivaPacchetto = $work->customerPacchetto
            && $work->status_lavoro === 'Lavoro Annullato'
            && $status !== 'Lavoro Annullato';

        if ($riattivaPacchetto && $work->customerPacchetto->residuo === 0) {
            throw ValidationException::withMessages([
                'status_lavoro' => 'Impossibile riattivare: il pacchetto collegato non ha più viaggi disponibili.',
            ]);
        }

        $work->update(['status_lavoro' => $status]);
    }

    public function assign(Work $work, Worker $worker): void
    {
        if ($work->workers()->exists()) {
            throw ValidationException::withMessages([
                'work_id' => 'Questo lavoro è già assegnato a un lavoratore.',
            ]);
        }

        $work->workers()->attach($worker->id);
        // Un lavoro gia' completato resta completato: si registra solo chi l'ha eseguito
        if ($work->status_lavoro !== 'Lavoro Completato') {
            $work->update(['status_lavoro' => 'Preso in Carico']);
        }
    }

    public function unassign(Work $work, Worker $worker): void
    {
        $work->workers()->detach($worker->id);

        if ($work->workers()->count() === 0) {
            $work->update(['status_lavoro' => 'In Sospeso']);
        }
    }

    /**
     * Verifica l'acquisto pacchetto scelto e restituisce l'id da salvare (null se non scalato).
     * Va chiamato dentro una transazione: il lock sull'acquisto evita di superare i viaggi residui.
     */
    public function pacchettoDaScalare(array $data, ?Work $work = null): ?int
    {
        if (! filled($data['customer_pacchetto_id'] ?? null)) {
            return null;
        }

        $acquisto = CustomerPacchetto::lockForUpdate()->find($data['customer_pacchetto_id']);

        if (! $acquisto || $acquisto->customer_id != ($data['customer_id'] ?? null)) {
            throw ValidationException::withMessages([
                'customer_pacchetto_id' => 'Il pacchetto selezionato non appartiene al cliente.',
            ]);
        }

        $utilizzati = $acquisto->works()
            ->where('status_lavoro', '!=', 'Lavoro Annullato')
            ->when($work, fn ($q) => $q->where('id', '!=', $work->id))
            ->count();

        if ($utilizzati >= $acquisto->viaggi_acquistati) {
            throw ValidationException::withMessages([
                'customer_pacchetto_id' => 'Il pacchetto selezionato non ha più viaggi disponibili.',
            ]);
        }

        return $acquisto->id;
    }

    /** Materiale registrato (da anagrafica) oppure libero, come nel form. */
    public function datiMateriale(array $data): array
    {
        $prezzo = filled($data['prezzo_materiale'] ?? null) ? $data['prezzo_materiale'] : 1.00;
        $quantita = filled($data['quantita_materiale'] ?? null) ? $data['quantita_materiale'] : 1.00;

        if (($data['materiale_option'] ?? null) == 'registrato') {
            $material = Material::find($data['material_id'] ?? null);

            return [
                'materiale' => $material?->name,
                'codice_eer' => $material?->eer_code,
                'material_id' => $material?->id,
                'prezzo_materiale' => $prezzo,
                'quantita_materiale' => $quantita,
            ];
        }

        return [
            'materiale' => $data['materiale_libero'] ?? null,
            'codice_eer' => null,
            'material_id' => null,
            'prezzo_materiale' => $prezzo,
            'quantita_materiale' => $quantita,
        ];
    }

    public function dataEsecuzione(array $data): ?string
    {
        return filled($data['data_esecuzione'] ?? null)
            ? Carbon::parse($data['data_esecuzione'])->format('Y-m-d H:i:s')
            : null;
    }

    /** ID della discarica o del cantiere scelto come destinazione. */
    public function datiDestinazione(array $data): array
    {
        $nome = $data['nome_destinazione'] ?? null;

        return [
            'deposit_id' => $nome === 'deposito' ? (($data['deposit_id'] ?? null) ?: null) : null,
            'warehouse_destinazione_id' => $nome === 'cantiere' ? (($data['warehouse_id'] ?? null) ?: null) : null,
        ];
    }
}
