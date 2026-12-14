<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    // Elenco dei clienti
    public function index()
    {
        $customers = Customer::all();

        return view('customers.index', compact('customers'));
    }

    // Mostra il form per creare un nuovo Customer
    public function create()
    {
        return view('customers.create');
    }

    // Mostra la scheda di un Customer
    public function show(Customer $customer)
    {
        return view('customers.show', compact('customer'));
    }

    // Salva un nuovo Customer
    public function store(Request $request)
    {
        $request->validate(Customer::rules($request->customer_type));

        Customer::create($request->all());

        return redirect()->route('customers.index')
            ->with('success', 'Cliente creato con successo.');
    }

    // Mostra il form per modificare un Customer
    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    // Aggiorna un Customer
    public function update(Request $request, Customer $customer)
    {
        $request->validate(Customer::rules($request->customer_type));

        $customer->update($request->all());

        return redirect()->route('customers.index')
            ->with('success', 'Cliente aggiornato con successo.');
    }

    // Elimina un Customer
    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Cliente eliminato con successo.');
    }
}
