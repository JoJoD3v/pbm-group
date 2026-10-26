@extends('layouts.dashboard')

@section('content')
<div class="container-fluid mt-4">
  <div class="card shadow mb-4">
    <div class="card-header py-3 d-flex align-items-center justify-content-between">
      <h6 class="m-0 font-weight-bold text-primary">Pacchetti Viaggi</h6>
      <a href="{{ route('pacchetti.create') }}" class="btn btn-primary">
        <i class="bi bi-plus"></i> Nuovo Pacchetto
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
        <table id="pacchettiTable" class="table table-bordered dataTable" width="100%" cellspacing="0">
          <thead class="thead-light">
            <tr>
              <th>Nome</th>
              <th>Categoria</th>
              <th>Viaggi</th>
              <th>Prezzo</th>
              <th>Acquisti</th>
              <th class="text-center">Azioni</th>
            </tr>
          </thead>
          <tbody>
            @foreach($pacchetti as $pacchetto)
              <tr>
                <td>{{ $pacchetto->nome }}</td>
                <td>{{ $pacchetto->categoria_label }}</td>
                <td>{{ $pacchetto->numero_viaggi }}</td>
                <td>€ {{ number_format($pacchetto->prezzo, 2, ',', '.') }}</td>
                <td>{{ $pacchetto->acquisti_count }}</td>
                <td class="text-center">
                  <a href="{{ route('pacchetti.edit', $pacchetto) }}" class="btn btn-warning">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form action="{{ route('pacchetti.destroy', $pacchetto) }}" method="POST" style="display:inline-block;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Eliminare questo pacchetto?')">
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
