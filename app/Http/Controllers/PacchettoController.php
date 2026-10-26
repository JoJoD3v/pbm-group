<?php

namespace App\Http\Controllers;

use App\Models\Pacchetto;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PacchettoController extends Controller implements HasMiddleware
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
        $pacchetti = Pacchetto::withCount('acquisti')->orderBy('nome')->get();

        return view('pacchetti.index', compact('pacchetti'));
    }

    public function create()
    {
        return view('pacchetti.form', ['pacchetto' => new Pacchetto]);
    }

    public function store(Request $request)
    {
        Pacchetto::create($this->validated($request));

        return redirect()->route('pacchetti.index')
            ->with('success', 'Pacchetto creato con successo.');
    }

    public function edit(Pacchetto $pacchetto)
    {
        return view('pacchetti.form', compact('pacchetto'));
    }

    public function update(Request $request, Pacchetto $pacchetto)
    {
        // Gli acquisti già registrati mantengono i propri viaggi/prezzo: la modifica vale per i nuovi acquisti
        $pacchetto->update($this->validated($request));

        return redirect()->route('pacchetti.index')
            ->with('success', 'Pacchetto aggiornato con successo.');
    }

    public function destroy(Pacchetto $pacchetto)
    {
        if ($pacchetto->acquisti()->exists()) {
            return redirect()->route('pacchetti.index')
                ->with('error', 'Impossibile eliminare: il pacchetto è stato acquistato da almeno un cliente.');
        }

        $pacchetto->delete();

        return redirect()->route('pacchetti.index')
            ->with('success', 'Pacchetto eliminato con successo.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nome' => 'required|string|max:255',
            'categoria' => ['required', Rule::in(array_keys(Pacchetto::CATEGORIE))],
            'numero_viaggi' => 'required|integer|min:1',
            'prezzo' => 'required|numeric|min:0',
            'note' => 'nullable|string',
        ]);
    }
}
