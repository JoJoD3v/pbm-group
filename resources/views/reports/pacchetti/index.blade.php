@extends('layouts.dashboard')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Report Pacchetti</h1>
        <a href="{{ route('reports.pacchetti.pdf', $filtri) }}" class="btn btn-danger">
            <i class="bi bi-file-earmark-pdf"></i> Esporta PDF
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form action="{{ route('reports.pacchetti.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="customer_id" class="form-label">Cliente</label>
                    <select name="customer_id" id="customer_id" class="form-select">
                        <option value="">Tutti</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(($filtri['customer_id'] ?? null) == $customer->id)>{{ $customer->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="categoria" class="form-label">Tipo Lavoro</label>
                    <select name="categoria" id="categoria" class="form-select">
                        <option value="">Tutti</option>
                        @foreach(\App\Models\Pacchetto::CATEGORIE as $value => $label)
                            <option value="{{ $value }}" @selected(($filtri['categoria'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="stato" class="form-label">Stato</label>
                    <select name="stato" id="stato" class="form-select">
                        <option value="">Tutti</option>
                        <option value="attivi" @selected(($filtri['stato'] ?? null) === 'attivi')>Con viaggi residui</option>
                        <option value="esauriti" @selected(($filtri['stato'] ?? null) === 'esauriti')>Esauriti</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Filtra</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        @foreach([
            ['Viaggi acquistati', $totali['acquistati'], 'primary'],
            ['Viaggi utilizzati', $totali['utilizzati'], 'warning'],
            ['Viaggi residui', $totali['residui'], 'success'],
            ['Incasso pacchetti', '€ '.number_format($totali['incasso'], 2, ',', '.'), 'info'],
        ] as [$label, $valore, $colore])
            <div class="col-md-3 mb-3">
                <div class="card border-left-{{ $colore }} shadow h-100 py-2">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-{{ $colore }} text-uppercase mb-1">{{ $label }}</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $valore }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>Cliente</th>
                            <th>Pacchetto</th>
                            <th>Tipo Lavoro</th>
                            <th>Data Acquisto</th>
                            <th>Acquistati</th>
                            <th>Utilizzati</th>
                            <th>Residui</th>
                            <th>Prezzo</th>
                            <th>Lavori</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($acquisti as $acquisto)
                            <tr>
                                <td>{{ $acquisto->customer->display_name }}</td>
                                <td>{{ $acquisto->pacchetto->nome }}</td>
                                <td>{{ $acquisto->pacchetto->categoria_label }}</td>
                                <td>{{ $acquisto->data_acquisto->format('d/m/Y') }}</td>
                                <td>{{ $acquisto->viaggi_acquistati }}</td>
                                <td>{{ $acquisto->utilizzati }}</td>
                                <td><span class="badge {{ $acquisto->residuo > 0 ? 'bg-success' : 'bg-secondary' }}">{{ $acquisto->residuo }}</span></td>
                                <td>€ {{ number_format($acquisto->prezzo_pagato, 2, ',', '.') }}</td>
                                <td>
                                    @if($acquisto->works->isNotEmpty())
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#lavori-{{ $acquisto->id }}">
                                            {{ $acquisto->works->count() }} <i class="bi bi-chevron-down"></i>
                                        </button>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @if($acquisto->works->isNotEmpty())
                                <tr class="collapse" id="lavori-{{ $acquisto->id }}">
                                    <td colspan="9" class="bg-light">
                                        <ul class="mb-0">
                                            @foreach($acquisto->works as $lavoro)
                                                <li>
                                                    <a href="{{ route('works.show', $lavoro) }}">#{{ $lavoro->id }}</a>
                                                    {{ $lavoro->tipo_lavoro }} —
                                                    {{ $lavoro->data_esecuzione?->format('d/m/Y H:i') ?? 'data N/D' }} —
                                                    <span class="{{ $lavoro->status_lavoro === 'Lavoro Annullato' ? 'text-decoration-line-through text-muted' : '' }}">{{ $lavoro->status_lavoro }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">Nessun acquisto trovato.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
