<?php

namespace App\Http\Controllers;

use App\Services\AiAgent\AiAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Chat con l'agente IA (solo sviluppatori). Stato conversazione in sessione. */
class AiAgentController extends Controller
{
    private const SESSION_KEY = 'ai_agent_state';

    public function index(Request $request)
    {
        // La pagina non ridisegna la cronologia: ogni apertura è una conversazione nuova
        $request->session()->forget(self::SESSION_KEY);

        return view('admin.ai-agent.index', [
            'configured' => filled(config('services.anthropic.key')),
        ]);
    }

    public function message(Request $request, AiAgent $agent)
    {
        $request->validate(['message' => 'required|string|max:4000']);

        return $this->handle($request, fn ($state) => $agent->send($state, $request->input('message'), $request->user()->id));
    }

    public function confirm(Request $request, AiAgent $agent)
    {
        $request->validate(['approve' => 'required|boolean']);

        return $this->handle($request, fn ($state) => $agent->resolve($state, $request->boolean('approve'), $request->user()->id));
    }

    public function reset(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['ok' => true]);
    }

    private function handle(Request $request, callable $step)
    {
        // Più chiamate al modello in una richiesta: il limite di default (30s) non basta
        set_time_limit(180);

        $state = $request->session()->get(self::SESSION_KEY, AiAgent::emptyState());

        try {
            $out = $step($state);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            Log::error('Agente IA: '.$e->getMessage(), ['exception' => $e]);

            return response()->json(['error' => 'Errore nella comunicazione con l\'agente. Riprova tra poco.'], 502);
        }

        // Si salva solo a passo riuscito: un errore lascia la conversazione com'era
        $request->session()->put(self::SESSION_KEY, $out['state']);

        return response()->json(['reply' => $out['reply'], 'pending' => $out['pending']]);
    }
}
