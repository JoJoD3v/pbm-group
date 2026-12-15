@extends('layouts.dashboard')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 mb-0 text-gray-800"><i class="bi bi-clock-history"></i> Storico conversazioni con Teppy</h1>
    <a href="{{ route('admin.ai-agent.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-robot"></i> Torna a Teppy</a>
</div>
<p class="small text-muted">Le conversazioni restano salvate per {{ \App\Models\AiMessage::RETENTION_DAYS }} giorni.</p>

<div class="card shadow">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr><th>Data</th><th>Utente</th><th>Prima domanda</th><th class="text-center">Scambi</th><th></th></tr>
            </thead>
            <tbody>
            @forelse($conversations as $c)
                <tr>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($c->started_at)->format('d/m/Y H:i') }}</td>
                    <td class="text-nowrap">{{ $c->user?->first_name }} {{ $c->user?->last_name }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($firsts[$c->first_id] ?? '', 110) }}</td>
                    <td class="text-center">{{ $c->turns }}</td>
                    <td class="text-end"><a href="{{ route('admin.ai-agent.conversation', $c->conversation_id) }}" class="btn btn-sm btn-primary rounded-pill">Apri</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Nessuna conversazione salvata.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $conversations->links() }}</div>
@endsection
