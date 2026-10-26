@extends('layouts.dashboard')

@section('content')
<div class="container-fluid mt-4">
  <div class="card shadow mb-4">
    <div class="card-header py-3">
      <h6 class="m-0 font-weight-bold text-primary">{{ $pacchetto->exists ? 'Modifica Pacchetto' : 'Nuovo Pacchetto' }}</h6>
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

      @if($pacchetto->exists)
        <div class="alert alert-info">Le modifiche valgono per i nuovi acquisti: gli acquisti già registrati mantengono viaggi e prezzo originali.</div>
      @endif

      <form action="{{ $pacchetto->exists ? route('pacchetti.update', $pacchetto) : route('pacchetti.store') }}" method="POST">
        @csrf
        @if($pacchetto->exists)
          @method('PUT')
        @endif

        <div class="mb-3">
          <label for="nome" class="form-label">Nome Pacchetto <span class="text-danger">*</span></label>
          <input type="text" name="nome" id="nome" class="form-control" value="{{ old('nome', $pacchetto->nome) }}" required>
        </div>

        <div class="mb-3">
          <label for="categoria" class="form-label">Tipo Lavoro <span class="text-danger">*</span></label>
          <select name="categoria" id="categoria" class="form-select" required>
            <option value="">Seleziona</option>
            @foreach(\App\Models\Pacchetto::CATEGORIE as $value => $label)
              <option value="{{ $value }}" @selected(old('categoria', $pacchetto->categoria) === $value)>{{ $label }}</option>
            @endforeach
          </select>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="numero_viaggi" class="form-label">Numero Viaggi <span class="text-danger">*</span></label>
            <input type="number" name="numero_viaggi" id="numero_viaggi" class="form-control" min="1" step="1"
                   value="{{ old('numero_viaggi', $pacchetto->numero_viaggi) }}" required>
          </div>
          <div class="col-md-6 mb-3">
            <label for="prezzo" class="form-label">Prezzo Pacchetto (€) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">€</span>
              <input type="number" name="prezzo" id="prezzo" class="form-control" min="0" step="0.01"
                     value="{{ old('prezzo', $pacchetto->prezzo) }}" required>
            </div>
          </div>
        </div>

        <div class="mb-3">
          <label for="note" class="form-label">Note</label>
          <textarea name="note" id="note" class="form-control" rows="3">{{ old('note', $pacchetto->note) }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Salva</button>
        <a href="{{ route('pacchetti.index') }}" class="btn btn-secondary">Indietro</a>
      </form>

    </div>
  </div>
</div>
@endsection
