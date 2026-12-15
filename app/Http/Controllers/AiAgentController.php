<?php

namespace App\Http\Controllers;

use App\Models\AiMessage;
use App\Services\AiAgent\AiAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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

        return $this->handle($request, 'message', $request->input('message'), fn ($state) => $agent->send($state, $request->input('message'), $request->user()->id));
    }

    public function confirm(Request $request, AiAgent $agent)
    {
        $request->validate(['approve' => 'required|boolean']);

        $approve = $request->boolean('approve');

        return $this->handle($request, $approve ? 'confirm' : 'reject', $approve ? 'Confermato' : 'Annullato', fn ($state) => $agent->resolve($state, $approve, $request->user()->id));
    }

    public function reset(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['ok' => true]);
    }

    /** Storico: elenco conversazioni, la più recente in alto. */
    public function history()
    {
        $conversations = AiMessage::query()
            ->select('conversation_id', 'user_id', DB::raw('MIN(created_at) as started_at'), DB::raw('MAX(created_at) as last_at'), DB::raw('COUNT(*) as turns'), DB::raw('MIN(id) as first_id'))
            ->groupBy('conversation_id', 'user_id')
            ->orderByDesc('last_at')
            ->with('user:id,first_name,last_name')
            ->paginate(30);

        $firsts = AiMessage::whereIn('id', $conversations->pluck('first_id'))->pluck('input', 'id');

        return view('admin.ai-agent.history', compact('conversations', 'firsts'));
    }

    public function conversation(string $conversation)
    {
        $messages = AiMessage::where('conversation_id', $conversation)->with('user:id,first_name,last_name')->orderBy('id')->get();
        abort_if($messages->isEmpty(), 404);

        return view('admin.ai-agent.conversation', compact('messages'));
    }

    private function handle(Request $request, string $kind, string $input, callable $step)
    {
        // Più chiamate al modello in una richiesta: il limite di default (30s) non basta
        set_time_limit(180);

        $state = $request->session()->get(self::SESSION_KEY, AiAgent::emptyState());
        $state['id'] ??= (string) Str::uuid(); // id conversazione per lo storico

        try {
            $out = $step($state);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            Log::error('Agente IA: '.$e->getMessage(), ['exception' => $e]);
            $this->log($request, $state['id'], $kind, $input, ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Errore nella comunicazione con l\'agente. Riprova tra poco.'], 502);
        }

        // Si salva solo a passo riuscito: un errore lascia la conversazione com'era
        $out['state']['id'] = $state['id'];
        $request->session()->put(self::SESSION_KEY, $out['state']);
        $this->log($request, $state['id'], $kind, $input, [
            'reply' => $out['reply'],
            'tools' => $out['trace'] ?: null,
            'pending' => $out['pending'],
        ]);

        return response()->json(['reply' => $out['reply'], 'pending' => $out['pending']]);
    }

    /** Lo storico non deve mai rompere la chat: un errore di scrittura finisce solo nel log. */
    private function log(Request $request, string $conversationId, string $kind, string $input, array $data): void
    {
        try {
            AiMessage::create(['user_id' => $request->user()->id, 'conversation_id' => $conversationId, 'kind' => $kind, 'input' => $input] + $data);

            // ponytail: pulizia "a lotteria" invece dello scheduler (che nel container non gira)
            if (random_int(1, 50) === 1) {
                AiMessage::where('created_at', '<', now()->subDays(AiMessage::RETENTION_DAYS))->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('Storico Teppy non salvato: '.$e->getMessage());
        }
    }
}
