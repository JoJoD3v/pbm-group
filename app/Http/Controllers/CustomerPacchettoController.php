<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPacchetto;
use App\Models\Pacchetto;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Auth;

class CustomerPacchettoController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            function (Request $request, Closure $next) {
                abort_unless(in_array(Auth::user()->role, ['amministratore', 'sviluppatore']), 403);

                return $next($request);
            },
        ];
    }

    public function index()
    {
        $acquisti = CustomerPacchetto::with(['customer', 'pacchetto'])
            ->withUtilizzati()
            ->orderByDesc('data_acquisto')
            ->get();

        return view('pacchetti.acquisti.index', compact('acquisti'));
    }

    public function create()
    {
        $customers = Customer::all()->sortBy('display_name')->values();
        $pacchetti = Pacchetto::orderBy('nome')->get();

        return view('pacchetti.acquisti.create', compact('customers', 'pacchetti'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'pacchetto_id' => 'required|exists:pacchetti,id',
            'viaggi_acquistati' => 'required|integer|min:1',
            'prezzo_pagato' => 'required|numeric|min:0',
            'data_acquisto' => 'required|date',
            'note' => 'nullable|string',
        ]);

        CustomerPacchetto::create($data);

        return redirect()->route('pacchetti-acquisti.index')
            ->with('success', 'Acquisto pacchetto registrato con successo.');
    }

    public function edit(CustomerPacchetto $acquisto)
    {
        $acquisto->load(['customer', 'pacchetto']);

        return view('pacchetti.acquisti.edit', compact('acquisto'));
    }

    public function update(Request $request, CustomerPacchetto $acquisto)
    {
        // Cliente e pacchetto non modificabili: i lavori scalati restano coerenti
        $data = $request->validate([
            'viaggi_acquistati' => 'required|integer|min:'.max(1, $acquisto->utilizzati),
            'prezzo_pagato' => 'required|numeric|min:0',
            'data_acquisto' => 'required|date',
            'note' => 'nullable|string',
        ], [
            'viaggi_acquistati.min' => 'I viaggi acquistati non possono essere meno di quelli già utilizzati ('.$acquisto->utilizzati.').',
        ]);

        $acquisto->update($data);

        return redirect()->route('pacchetti-acquisti.index')
            ->with('success', 'Acquisto pacchetto aggiornato con successo.');
    }

    public function destroy(CustomerPacchetto $acquisto)
    {
        if ($acquisto->utilizzati > 0) {
            return redirect()->route('pacchetti-acquisti.index')
                ->with('error', 'Impossibile eliminare: ci sono lavori scalati da questo pacchetto.');
        }

        $acquisto->delete();

        return redirect()->route('pacchetti-acquisti.index')
            ->with('success', 'Acquisto pacchetto eliminato con successo.');
    }
}
