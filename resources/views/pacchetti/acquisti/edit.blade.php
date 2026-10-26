@extends('layouts.dashboard')

@section('content')
<div class="container-fluid mt-4">
  <div class="card shadow mb-4">
    <div class="card-header py-3">
      <h6 class="m-0 font-weight-bold text-primary">Modifica Acquisto Pacchetto</h6>
    </div>
    <div class="card-body">

      @if($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <p><strong>Cliente:</strong> {{ $acquisto->customer->display_name }}</p>
      <p><strong>Pacchetto:</strong> {{ $acquisto->pacchetto->nome }} – {{ $acquisto->pacchetto->categoria_label }}</p>
      <p><strong>Viaggi utilizzati:</strong> {{ $acquisto->utilizzati }}</p>

      <form action="{{ route('pacchetti-acquisti.update', $acquisto) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="viaggi_acquistati" class="form-label">Viaggi <span class="text-danger">*</span></label>
            <input type="number" name="viaggi_acquistati" id="viaggi_acquistati" class="form-control"
                   min="{{ max(1, $acquisto->utilizzati) }}" step="1"
                   value="{{ old('viaggi_acquistati', $acquisto->viaggi_acquistati) }}" required>
          </div>
          <div class="col-md-4 mb-3">
            <label for="prezzo_pagato" class="form-label">Prezzo Pagato (€) <span class="text-danger">*</span></label>
            <input type="number" name="prezzo_pagato" id="prezzo_pagato" class="form-control" min="0" step="0.01"
                   value="{{ old('prezzo_pagato', $acquisto->prezzo_pagato) }}" required>
          </div>
          <div class="col-md-4 mb-3">
            <label for="data_acquisto" class="form-label">Data Acquisto <span class="text-danger">*</span></label>
            <input type="date" name="data_acquisto" id="data_acquisto" class="form-control"
                   value="{{ old('data_acquisto', $acquisto->data_acquisto->toDateString()) }}" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="note" class="form-label">Note</label>
          <textarea name="note" id="note" class="form-control" rows="3">{{ old('note', $acquisto->note) }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Aggiorna</button>
        <a href="{{ route('pacchetti-acquisti.index') }}" class="btn btn-secondary">Indietro</a>
      </form>

    </div>
  </div>
</div>
@endsection
