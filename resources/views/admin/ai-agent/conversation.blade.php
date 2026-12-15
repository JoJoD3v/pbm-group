@extends('layouts.dashboard')

@section('content')
<style>
    .hx-turn { margin-bottom: 1.25rem; }
    .hx-q, .hx-a { padding: .7rem 1rem; border-radius: 1rem; white-space: pre-wrap; word-break: break-word; max-width: 80%; }
    .hx-q { background: var(--arancio-mezzo); color: #fff; margin-left: auto; border-bottom-right-radius: .3rem; }
    .hx-q.hx-confirm { background: #198754; } .hx-q.hx-reject { background: #6c757d; }
    .hx-a { background: #fff; border: 1px solid #e5e7eb; border-bottom-left-radius: .3rem; }
    .hx-meta { font-size: .72rem; color: #6b7280; margin: .2rem .3rem; }
    .hx-tools { max-width: 80%; font-size: .8rem; }
    .hx-tools pre { background: #1f2430; color: #e5e7eb; padding: .5rem .75rem; border-radius: .5rem; white-space: pre-wrap; margin: .25rem 0; font-size: .75rem; max-height: 16rem; overflow: auto; }
</style>

@php $first = $messages->first(); @endphp
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h1 class="h5 mb-0 text-gray-800">Conversazione del {{ $first->created_at->format('d/m/Y H:i') }}</h1>
        <div class="small text-muted">{{ $first->user?->first_name }} {{ $first->user?->last_name }} · {{ $messages->count() }} scambi</div>
    </div>
    <a href="{{ route('admin.ai-agent.history') }}" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-arrow-left"></i> Storico</a>
</div>

@foreach($messages as $m)
<div class="hx-turn">
    <div class="d-flex flex-column align-items-end">
        <div class="hx-q {{ $m->kind !== 'message' ? 'hx-'.$m->kind : '' }}">@if($m->kind !== 'message')<i class="bi {{ $m->kind === 'confirm' ? 'bi-check-lg' : 'bi-x-lg' }}"></i> @endif{{ $m->input }}</div>
        <div class="hx-meta">{{ $m->created_at->format('H:i:s') }}</div>
    </div>

    @if($m->tools)
    <details class="hx-tools mb-1">
        <summary class="text-muted"><i class="bi bi-database"></i> {{ count($m->tools) }} strumenti usati da Teppy</summary>
        @foreach($m->tools as $t)
            <div class="mt-2">
                <strong>{{ $t['tool'] }}</strong>
                @if(!empty($t['is_error']))<span class="badge bg-danger">errore</span>@endif
                <pre>{{ $t['tool'] === 'query_db' ? ($t['input']['sql'] ?? '') : json_encode($t['input'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                <div class="text-muted">Risultato:</div>
                <pre>{{ $t['result'] }}</pre>
            </div>
        @endforeach
    </details>
    @endif

    @if($m->error)
        <div class="alert alert-danger py-2 px-3 small hx-tools mb-1"><i class="bi bi-exclamation-octagon"></i> Errore: {{ $m->error }}</div>
    @endif
    @if(filled($m->reply))
        <div class="hx-a">{{ $m->reply }}</div>
    @endif
    @if($m->pending)
        <div class="alert alert-warning py-2 px-3 small hx-tools mt-1 mb-0">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Proposte da confermare:</strong>
            <div class="mt-1" style="white-space: pre-wrap">{{ implode("\n\n", $m->pending) }}</div>
        </div>
    @endif
</div>
@endforeach
@endsection
