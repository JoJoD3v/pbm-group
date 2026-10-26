@extends('layouts.dashboard')

@section('content')
<div class="container-fluid mt-4">
  <div class="card shadow mb-4">
    <div class="card-header py-3">
      <h6 class="m-0 font-weight-bold text-primary">Registra Acquisto Pacchetto</h6>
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

      <form action="{{ route('pacchetti-acquisti.store') }}" method="POST">
        @csrf

        <div class="mb-3">
          <label for="customer_id" class="form-label">Cliente <span class="text-danger">*</span></label>
          <select name="customer_id" id="customer_id" class="form-select" required>
            <option value="">Seleziona Cliente</option>
            @foreach($customers as $customer)
              <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->display_name }}</option>
            @endforeach
          </select>
        </div>

        <div class="mb-3">
          <label for="pacchetto_id" class="form-label">Pacchetto <span class="text-danger">*</span></label>
          <select name="pacchetto_id" id="pacchetto_id" class="form-select" required>
            <option value="">Seleziona Pacchetto</option>
            @foreach($pacchetti as $pacchetto)
              <option value="{{ $pacchetto->id }}" data-viaggi="{{ $pacchetto->numero_viaggi }}" data-prezzo="{{ $pacchetto->prezzo }}"
                      @selected(old('pacchetto_id') == $pacchetto->id)>
                {{ $pacchetto->nome }} – {{ $pacchetto->categoria_label }} ({{ $pacchetto->numero_viaggi }} viaggi)
              </option>
            @endforeach
          </select>
        </div>

        <div class="row">
          <div class="col-md-4 mb-3">
            <label for="viaggi_acquistati" class="form-label">Viaggi <span class="text-danger">*</span></label>
            <input type="number" name="viaggi_acquistati" id="viaggi_acquistati" class="form-control" min="1" step="1"
                   value="{{ old('viaggi_acquistati') }}" required>
          </div>
          <div class="col-md-4 mb-3">
            <label for="prezzo_pagato" class="form-label">Prezzo Pagato (€) <span class="text-danger">*</span></label>
            <input type="number" name="prezzo_pagato" id="prezzo_pagato" class="form-control" min="0" step="0.01"
                   value="{{ old('prezzo_pagato') }}" required>
          </div>
          <div class="col-md-4 mb-3">
            <label for="data_acquisto" class="form-label">Data Acquisto <span class="text-danger">*</span></label>
            <input type="date" name="data_acquisto" id="data_acquisto" class="form-control"
                   value="{{ old('data_acquisto', now()->toDateString()) }}" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="note" class="form-label">Note</label>
          <textarea name="note" id="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Salva</button>
        <a href="{{ route('pacchetti-acquisti.index') }}" class="btn btn-secondary">Indietro</a>
      </form>

    </div>
  </div>
</div>

<script>
// Precompila viaggi e prezzo dal pacchetto scelto (restano modificabili)
document.getElementById('pacchetto_id').addEventListener('change', function () {
  var opt = this.selectedOptions[0];
  if (!opt || !opt.value) return;
  document.getElementById('viaggi_acquistati').value = opt.dataset.viaggi;
  document.getElementById('prezzo_pagato').value = opt.dataset.prezzo;
});
</script>
@endsection
