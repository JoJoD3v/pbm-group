@extends('layouts.dashboard')

@section('content')
<div class="container-fluid mt-4">
  <div class="card shadow mb-4">
    <div class="card-header py-3 d-flex align-items-center justify-content-between">
      <h6 class="m-0 font-weight-bold text-primary">Clienti Acquirenti Pacchetti</h6>
      <a href="{{ route('pacchetti-acquisti.create') }}" class="btn btn-primary">
        <i class="bi bi-plus"></i> Registra Acquisto
      </a>
    </div>
    <div class="card-body">

      @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
      @endif

      <div class="table-responsive">
        <table id="acquistiTable" class="table table-bordered dataTable" width="100%" cellspacing="0">
          <thead class="thead-light">
            <tr>
              <th>Cliente</th>
              <th>Pacchetto</th>
              <th>Tipo Lavoro</th>
              <th>Data Acquisto</th>
              <th>Acquistati</th>
              <th>Utilizzati</th>
              <th>Residui</th>
              <th>Prezzo Pagato</th>
              <th class="text-center">Azioni</th>
            </tr>
          </thead>
          <tbody>
            @foreach($acquisti as $acquisto)
              <tr>
                <td>{{ $acquisto->customer->display_name }}</td>
                <td>{{ $acquisto->pacchetto->nome }}</td>
                <td>{{ $acquisto->pacchetto->categoria_label }}</td>
                <td data-order="{{ $acquisto->data_acquisto->format('Y-m-d') }}">{{ $acquisto->data_acquisto->format('d/m/Y') }}</td>
                <td>{{ $acquisto->viaggi_acquistati }}</td>
                <td>{{ $acquisto->utilizzati }}</td>
                <td>
                  <span class="badge {{ $acquisto->residuo > 0 ? 'bg-success' : 'bg-secondary' }}">{{ $acquisto->residuo }}</span>
                </td>
                <td>€ {{ number_format($acquisto->prezzo_pagato, 2, ',', '.') }}</td>
                <td class="text-center">
                  <a href="{{ route('pacchetti-acquisti.edit', $acquisto) }}" class="btn btn-warning">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form action="{{ route('pacchetti-acquisti.destroy', $acquisto) }}" method="POST" style="display:inline-block;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Eliminare questo acquisto?')">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>
@endsection
