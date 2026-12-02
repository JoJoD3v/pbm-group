<?php

namespace App\Http\Controllers;

use App\Models\Appaltatore;
use App\Models\Customer;
use App\Models\CustomerPacchetto;
use App\Models\Deposit;
use App\Models\Material;
use App\Models\Service;
use App\Models\Warehouse;
use App\Models\Work;
use App\Models\Worker;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkController extends Controller
{
    private function buildFilteredQuery(Request $request)
    {
        $query = Work::with(['customer', 'appaltatore', 'workers']);

        $date = $request->input('data', Carbon::today()->format('Y-m-d'));
        $query->whereDate('data_esecuzione', $date);

        return $query->orderBy('data_esecuzione', 'asc')
            ->orderBy('created_at', 'asc');
    }

    public function index(Request $request)
    {
        $currentDate = $request->input('data', Carbon::today()->format('Y-m-d'));
        $works = $this->buildFilteredQuery($request)->get();

        return view('works.index', [
            'works' => $works,
            'pageTitle' => 'Elenco Lavori',
            'indexRoute' => 'works.index',
            'currentDate' => $currentDate,
        ]);
    }

    public function assigned(Request $request)
    {
        $currentDate = $request->input('data', Carbon::today()->format('Y-m-d'));
        $works = $this->buildFilteredQuery($request)
            ->whereHas('workers')
            ->get();

        return view('works.index', [
            'works' => $works,
            'pageTitle' => 'Elenco Lavori Assegnati',
            'indexRoute' => 'works.assigned',
            'showAssignedWorkerColumn' => true,
            'currentDate' => $currentDate,
        ]);
    }

    public function unassigned(Request $request)
    {
        $currentDate = $request->input('data', Carbon::today()->format('Y-m-d'));
        $works = $this->buildFilteredQuery($request)
            ->whereDoesntHave('workers')
            ->get();

        return view('works.index', [
            'works' => $works,
            'pageTitle' => 'Elenco Lavori Non Assegnati',
            'indexRoute' => 'works.unassigned',
            'currentDate' => $currentDate,
        ]);
    }

    public function statuses(Request $request)
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? $ids : [];

        if (empty($ids)) {
            return response()->json([
                'server_time' => now()->toIso8601String(),
                'statuses' => [],
            ]);
        }

        $statuses = Work::whereIn('id', $ids)
            ->get(['id', 'status_lavoro'])
            ->mapWithKeys(function ($work) {
                return [$work->id => $work->status_lavoro];
            });

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'statuses' => $statuses,
        ]);
    }

    public function create()
    {
        // Recupera dati utili per i select:
        $customers = Customer::all()->sortBy(fn ($c) => $c->customer_type === 'fisica' ? $c->full_name : $c->ragione_sociale)->values();
        $materials = Material::all();
        $warehouses = Warehouse::all();
        $acquistiPacchetti = $this->acquistiPacchettiPerCliente();

        return view('works.create', compact('customers', 'materials', 'warehouses', 'acquistiPacchetti'));
    }

    public function createDisposal()
    {
        // Recupera dati utili per i select:
        $customers = Customer::all()->sortBy(fn ($c) => $c->customer_type === 'fisica' ? $c->full_name : $c->ragione_sociale)->values();
        $materials = Material::with('deposits')->get();
        $warehouses = Warehouse::all();
        $acquistiPacchetti = $this->acquistiPacchettiPerCliente();

        return view('works.create_disposal', compact('customers', 'materials', 'warehouses', 'acquistiPacchetti'));
    }

    /**
     * Acquisti pacchetto selezionabili nel form lavoro, raggruppati per cliente.
     * In modifica include anche l'acquisto già collegato al lavoro anche se esaurito.
     */
    private function acquistiPacchettiPerCliente(?Work $work = null)
    {
        return CustomerPacchetto::with('pacchetto')
            ->withUtilizzati()
            ->orderBy('data_acquisto')
            ->get()
            ->filter(fn ($a) => $a->residuo > 0 || $a->id === $work?->customer_pacchetto_id)
            ->groupBy('customer_id')
            ->map(fn ($gruppo) => $gruppo->map(fn ($a) => ['id' => $a->id, 'label' => $a->label])->values());
    }

    /**
     * Verifica l'acquisto pacchetto scelto e restituisce l'id da salvare (null se non scalato).
     * Va chiamato dentro una transazione: il lock sull'acquisto evita di superare i viaggi residui.
     */
    private function pacchettoDaScalare(Request $request, ?Work $work = null): ?int
    {
        if (! $request->filled('customer_pacchetto_id')) {
            return null;
        }

        $acquisto = CustomerPacchetto::lockForUpdate()->find($request->customer_pacchetto_id);

        if (! $acquisto || $acquisto->customer_id != $request->customer_id) {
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

    public function createServizi()
    {
        $customers = Customer::all()->sortBy(fn ($c) => $c->customer_type === 'fisica' ? $c->full_name : $c->ragione_sociale)->values();
        $appaltatori = Appaltatore::all()->sortBy(fn ($a) => $a->tipo_soggetto === 'fisica' ? $a->full_name : $a->ragione_sociale)->values();
        $services = Service::orderBy('nome_servizio')->get();

        return view('works.create_servizi', compact('customers', 'appaltatori', 'services'));
    }

    /**
     * Ottieni i depositi associati a un materiale specifico
     */
    public function getDepositsByMaterial($materialId)
    {
        $material = Material::with('deposits')->findOrFail($materialId);

        return response()->json($material->deposits);
    }

    public function store(Request $request)
    {
        if ($request->input('tipo_lavoro') === 'Servizi') {
            return $this->storeServizi($request);
        }

        // La validazione può essere complessa in base alle opzioni scelte; qui un esempio base:
        $request->validate([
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
            // Altri campi vanno validati secondo la logica della app
        ]);

        // Se è stato usato il materiale libero, usa quel campo; altrimenti, se si è scelto un materiale registrato,
        // si potrebbe recuperare il nome e il codice eer dal materiale selezionato.
        if ($request->materiale_option == 'registrato') {
            // Imposta "materiale" e "codice_eer" in base al materiale selezionato
            $material = Material::find($request->material_id);
            $dataMateriale = [
                'materiale' => $material ? $material->name : null,
                'codice_eer' => $material ? $material->eer_code : null,
                'material_id' => $material ? $material->id : null,
                'prezzo_materiale' => $request->filled('prezzo_materiale') ? $request->prezzo_materiale : 1.00,
                'quantita_materiale' => $request->filled('quantita_materiale') ? $request->quantita_materiale : 1.00,
            ];
        } else {
            $dataMateriale = [
                'materiale' => $request->input('materiale_libero'),
                'codice_eer' => null,
                'material_id' => null,
                'prezzo_materiale' => $request->filled('prezzo_materiale') ? $request->prezzo_materiale : 1.00,
                'quantita_materiale' => $request->filled('quantita_materiale') ? $request->quantita_materiale : 1.00,
            ];
        }

        // Per il "nome destinazione" la logica viene gestita dal form (la select indica quale opzione è stata scelta)
        // e, in alcuni casi, i campi indirizzo, latitude e longitude vengono auto-riempiti.

        $dataEsecuzione = $request->filled('data_esecuzione')
            ? Carbon::parse($request->data_esecuzione)->format('Y-m-d H:i:s')
            : null;

        // Salva l'ID della discarica o del cantiere scelto come destinazione
        $dataDestinazione = [
            'deposit_id' => $request->nome_destinazione === 'deposito' ? ($request->deposit_id ?: null) : null,
            'warehouse_destinazione_id' => $request->nome_destinazione === 'cantiere' ? ($request->warehouse_id ?: null) : null,
        ];

        DB::transaction(function () use ($request, $dataMateriale, $dataEsecuzione, $dataDestinazione) {
            $pacchettoId = $this->pacchettoDaScalare($request);

            Work::create(array_merge(
                $request->all(),
                $dataMateriale,
                ['data_esecuzione' => $dataEsecuzione],
                ['iva_applicata' => $request->boolean('iva_applicata')],
                $dataDestinazione,
                ['customer_pacchetto_id' => $pacchettoId],
                $pacchettoId ? ['costo_lavoro' => 0] : []
            ));
        });

        return redirect()->route('works.index')
            ->with('success', 'Work creato con successo.');
    }

    private function storeServizi(Request $request)
    {
        $request->validate([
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
        ]);

        if ($request->filled('customer_id') && $request->filled('appaltatore_id')) {
            return back()->withInput()
                ->withErrors(['customer_id' => 'Seleziona solo Cliente oppure solo Appaltatore, non entrambi.']);
        }

        $dataEsecuzione = $request->filled('data_esecuzione')
            ? Carbon::parse($request->data_esecuzione)->format('Y-m-d H:i:s')
            : null;

        $work = DB::transaction(function () use ($request, $dataEsecuzione) {
            $costoManuale = $request->filled('costo_lavoro') ? (float) $request->costo_lavoro : 0;
            $totaleServizi = 0;

            $righeServizi = [];
            foreach ($request->input('servizi') as $riga) {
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
                'customer_id' => $request->input('customer_id') ?: null,
                'appaltatore_id' => $request->input('appaltatore_id') ?: null,
                'data_esecuzione' => $dataEsecuzione,
                'costo_lavoro' => round($totaleServizi + $costoManuale, 2),
                'modalita_pagamento' => $request->input('modalita_pagamento'),
                'indirizzo_destinazione' => $request->input('indirizzo_destinazione'),
                'indirizzo_partenza' => $request->input('indirizzo_partenza'),
                'note' => $request->input('note'),
            ]);

            foreach ($righeServizi as $riga) {
                $work->servizi()->create($riga);
            }

            return $work;
        });

        return redirect()->route('works.show', $work->id)
            ->with('success', 'Lavoro Servizi creato con successo.');
    }

    public function show(Work $work)
    {
        // Carica le ricevute, il borderò, l'appaltatore e i servizi associati al lavoro
        $work->load(['ricevute', 'bordero.pezzi', 'appaltatore', 'servizi']);

        return view('works.show', compact('work'));
    }

    public function edit(Work $work)
    {
        $customers = Customer::all();
        $materials = Material::all();
        $warehouses = Warehouse::all();
        $workers = Worker::orderBy('cognome_worker')->get();
        $deposits = Deposit::orderBy('name')->get();
        $work->load('workers');
        $acquistiPacchetti = $this->acquistiPacchettiPerCliente($work);
        $selectedPacchetto = $work->customer_pacchetto_id;

        return view('works.edit', compact('work', 'customers', 'materials', 'warehouses', 'workers', 'deposits', 'acquistiPacchetti', 'selectedPacchetto'));
    }

    public function update(Request $request, Work $work)
    {
        // Validazione simile a store (da adattare)
        $request->validate([
            'tipo_lavoro' => 'required|string|max:255',
            'customer_id' => 'required|exists:customers,id',
            'nome_partenza' => 'nullable|string|max:255',
            'indirizzo_partenza' => 'nullable|string|max:255',
            'nome_destinazione' => ($work->tipo_lavoro === 'Servizi' ? 'nullable' : 'required').'|string|max:255',
            'indirizzo_destinazione' => 'required|string|max:255',
            'data_esecuzione' => 'nullable|date',
            'costo_lavoro' => 'nullable|numeric',
            'modalita_pagamento' => 'nullable|string|max:255',
            'prezzo_materiale' => 'nullable|numeric|min:0',
            'quantita_materiale' => 'nullable|numeric|min:0',
            'iva_applicata' => 'nullable|boolean',
            'worker_id' => 'nullable|exists:workers,id',
            'customer_pacchetto_id' => 'nullable|exists:customer_pacchetti,id',
        ]);

        if ($request->materiale_option == 'registrato') {
            $material = Material::find($request->material_id);
            $dataMateriale = [
                'materiale' => $material ? $material->name : null,
                'codice_eer' => $material ? $material->eer_code : null,
                'material_id' => $material ? $material->id : null,
                'prezzo_materiale' => $request->filled('prezzo_materiale') ? $request->prezzo_materiale : 1.00,
                'quantita_materiale' => $request->filled('quantita_materiale') ? $request->quantita_materiale : 1.00,
            ];
        } else {
            $dataMateriale = [
                'materiale' => $request->input('materiale_libero'),
                'codice_eer' => null,
                'material_id' => null,
                'prezzo_materiale' => $request->filled('prezzo_materiale') ? $request->prezzo_materiale : 1.00,
                'quantita_materiale' => $request->filled('quantita_materiale') ? $request->quantita_materiale : 1.00,
            ];
        }

        $dataEsecuzione = $request->filled('data_esecuzione')
            ? Carbon::parse($request->data_esecuzione)->format('Y-m-d H:i:s')
            : null;

        // Salva l'ID della discarica o del cantiere scelto come destinazione
        $dataDestinazione = [
            'deposit_id' => $request->nome_destinazione === 'deposito' ? ($request->deposit_id ?: null) : null,
            'warehouse_destinazione_id' => $request->nome_destinazione === 'cantiere' ? ($request->warehouse_id ?: null) : null,
        ];

        DB::transaction(function () use ($request, $work, $dataMateriale, $dataEsecuzione, $dataDestinazione) {
            $pacchettoId = $this->pacchettoDaScalare($request, $work);

            $work->update(array_merge(
                $request->all(),
                $dataMateriale,
                ['data_esecuzione' => $dataEsecuzione],
                ['iva_applicata' => $request->boolean('iva_applicata')],
                $dataDestinazione,
                ['customer_pacchetto_id' => $pacchettoId],
                $pacchettoId ? ['costo_lavoro' => 0] : []
            ));
        });

        // Cambio/rimozione dipendente (stessa logica stati di WorkAssignmentController)
        $workerAttuale = optional($work->workers()->first())->id;
        $workerNuovo = $request->filled('worker_id') ? (int) $request->worker_id : null;
        if ($workerNuovo !== $workerAttuale) {
            $work->workers()->sync($workerNuovo ? [$workerNuovo] : []);
            if (! $workerNuovo) {
                $work->update(['status_lavoro' => 'In Sospeso']);
            } elseif (! $workerAttuale && $work->status_lavoro !== 'Lavoro Completato') {
                $work->update(['status_lavoro' => 'Preso in Carico']);
            }
        }

        return redirect()->route('works.index')
            ->with('success', 'Work aggiornato con successo.');
    }

    public function destroy(Work $work)
    {
        $work->delete();

        return redirect()->route('works.index')
            ->with('success', 'Work eliminato con successo.');
    }

    public function complete(Work $work)
    {
        if (!$work->workers()->exists()) {
            return redirect()->route('works.show', $work->id)
                ->with('error', 'Impossibile completare: il lavoro non è assegnato a nessun dipendente.');
        }

        $work->update(['status_lavoro' => 'Lavoro Completato']);

        return redirect()->route('works.show', $work->id)
            ->with('success', 'Lavoro impostato come completato.');
    }

    public function updateStatus(Request $request, Work $work)
    {
        $request->validate([
            'status_lavoro' => 'required|in:' . implode(',', Work::STATUSES),
        ]);

        // Riattivare un lavoro annullato riconsuma un viaggio del pacchetto
        $riattivaPacchetto = $work->customerPacchetto
            && $work->status_lavoro === 'Lavoro Annullato'
            && $request->status_lavoro !== 'Lavoro Annullato';

        if ($riattivaPacchetto && $work->customerPacchetto->residuo === 0) {
            return redirect()->route('works.show', $work->id)
                ->with('error', 'Impossibile riattivare: il pacchetto collegato non ha più viaggi disponibili.');
        }

        $work->update(['status_lavoro' => $request->status_lavoro]);

        return redirect()->route('works.show', $work->id)
            ->with('success', 'Status del lavoro aggiornato.');
    }
}
