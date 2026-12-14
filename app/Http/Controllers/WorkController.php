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
use App\Services\WorkService;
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

    public function store(Request $request, WorkService $service)
    {
        if ($request->input('tipo_lavoro') === 'Servizi') {
            $work = $service->createServizi($request->all());

            return redirect()->route('works.show', $work->id)
                ->with('success', 'Lavoro Servizi creato con successo.');
        }

        $service->create($request->all());

        return redirect()->route('works.index')
            ->with('success', 'Work creato con successo.');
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

    public function update(Request $request, Work $work, WorkService $service)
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

        $data = $request->all();

        DB::transaction(function () use ($data, $work, $service) {
            $pacchettoId = $service->pacchettoDaScalare($data, $work);

            $work->update(array_merge(
                $data,
                $service->datiMateriale($data),
                ['data_esecuzione' => $service->dataEsecuzione($data)],
                ['iva_applicata' => filter_var($data['iva_applicata'] ?? false, FILTER_VALIDATE_BOOLEAN)],
                $service->datiDestinazione($data),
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

    public function updateStatus(Request $request, Work $work, WorkService $service)
    {
        try {
            $service->updateStatus($work, (string) $request->input('status_lavoro'));
        } catch (ValidationException $e) {
            return redirect()->route('works.show', $work->id)
                ->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('works.show', $work->id)
            ->with('success', 'Status del lavoro aggiornato.');
    }
}
