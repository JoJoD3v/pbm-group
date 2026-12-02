@extends('layouts.dashboard')

@php
use Illuminate\Support\Str;
@endphp

@section('content')
<div class="container-fluid mt-4">
  <div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
      <h6 class="m-0 font-weight-bold text-primary">Lavoro
        @if($work->customer)
          {{ $work->customer->customer_type == 'fisica' ? $work->customer->full_name : $work->customer->ragione_sociale }}
        @endif
      </h6>
      @if(!in_array($work->status_lavoro, ['Lavoro Completato', 'Concluso']))
        <form action="{{ route('works.complete', $work->id) }}" method="POST" class="mb-0">
          @csrf
          <button type="submit" class="btn btn-success btn-sm" @disabled($work->workers->isEmpty()) @if($work->workers->isEmpty()) title="Assegna prima il lavoro a un dipendente" @endif>
            <i class="bi bi-check-circle"></i> Imposta come Completato
          </button>
        </form>
      @else
        <span class="badge badge-success">Lavoro Completato</span>
      @endif
      @if(auth()->user()->role === 'sviluppatore')
        <form action="{{ route('works.status.update', $work->id) }}" method="POST" class="mb-0 d-flex align-items-center ml-2">
          @csrf
          @method('PATCH')
          <select name="status_lavoro" class="form-control form-control-sm mr-1">
            @foreach(\App\Models\Work::STATUSES as $s)
              <option value="{{ $s }}" @selected($work->status_lavoro === $s)>{{ $s }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-warning btn-sm text-nowrap">Cambia status</button>
        </form>
      @endif
    </div>
    <div class="card-body">
      @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
      @endif
      <div class="row">
        <!-- Colonna sinistra con i dettagli del lavoro -->
        <div class="col-lg-6">
          <div class="card mb-4">
            <div class="card-body">
              <h5 class="card-title">
                Dettagli Lavoro                    
                <hr>
              </h5>
              <div class="row mb-3">
                <div class="col-md-6">
                  <strong>Tipo Lavoro:</strong>
                  <p>
                    {{ $work->tipo_lavoro }}
                    @if($work->customerPacchetto)
                      <br><span class="badge bg-info text-dark"><i class="bi bi-box-seam"></i> Scalato da pacchetto: {{ $work->customerPacchetto->pacchetto->nome }}</span>
                    @endif
                  </p>
                </div>
                <div class="col-md-6">
                  <strong>Cliente:</strong>
                  <p>
                    @if($work->customer)
                      {{ $work->customer->customer_type == 'fisica' ? $work->customer->full_name : $work->customer->ragione_sociale }}
                    @else
                      N/D
                    @endif
                  </p>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-6">                  <strong>Data Esecuzione:</strong>
                  <p>
                    @if($work->data_esecuzione)
                      @formatDateTime($work->data_esecuzione)
                    @else
                      N/D
                    @endif
                  </p>
                </div>
                <div class="col-md-6">
                  <strong>Costo Lavoro:</strong>
                  <p>
                    @if($work->costo_lavoro)
                      {{ number_format($work->costo_lavoro, 2, ',', '.') }} €
                    @else
                      N/D
                    @endif
                  </p>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-6">
                  <strong>Modalità Pagamento:</strong>
                  <p>{{ $work->modalita_pagamento ?? 'N/D' }}</p>
                </div>
                <div class="col-md-6">
                  <strong>Materiale:</strong>
                  <p>
                    @if($work->materiale)
                      {{ $work->materiale }}
                      @if($work->codice_eer)
                        ({{ $work->codice_eer }})
                      @endif
                    @else
                      N/D
                    @endif
                  </p>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-6">
                  <strong>Nome Destinazione:</strong>
                  <p>{{ $work->nome_destinazione }}</p>
                  @if($work->nome_destinazione === 'deposito' && $work->deposit)
                    @include('works.partials.discarica', ['deposit' => $work->deposit])
                  @endif
                </div>
                <div class="col-md-6">
                  <strong>Status Lavoro:</strong>
                  @php
                    $status = $work->status_lavoro;
                    $statusBadge = 'secondary';
                    if ($status === 'Preso in Carico') $statusBadge = 'info';
                    if ($status === 'Lavoro Iniziato') $statusBadge = 'primary';
                    if ($status === 'Lavoro Completato' || $status === 'Concluso') $statusBadge = 'success';
                    if ($status === 'Lavoro Annullato') $statusBadge = 'danger';
                  @endphp
                  <span class="badge bg-{{ $statusBadge }}">{{ $status ?? 'In Sospeso' }}</span>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-6">
                  <strong>Indirizzo Partenza:</strong>
                  <p>{{ $work->indirizzo_partenza ?? 'N/D' }}</p>
                  <strong>{{ $work->tipo_lavoro === 'Servizi' ? 'Indirizzo Intervento' : 'Indirizzo Destinazione' }}:</strong>
                  <p>{{ $work->indirizzo_destinazione ?? 'N/D' }}</p>
                </div>
                <div class="col-md-6">
                  <strong>Coordinate:</strong>
                  <p>
                    Latitudine: {{ $work->latitude_destinazione }}<br>
                    Longitudine: {{ $work->longitude_destinazione }}
                  </p>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-md-6">                  <strong>Data Creazione:</strong>
                  <p>@formatDateTime($work->created_at)</p>
                </div>
                <div class="col-md-6">
                  <strong>Data Aggiornamento:</strong>
                  <p>@formatDateTime($work->updated_at)</p>
                </div>
              </div>

              @if($work->note)
              <div class="row mb-3">
                <div class="col-12">
                  <strong>Note:</strong>
                  <p>{{ $work->note }}</p>
                </div>
              </div>
              @endif

              <div class="mt-3">
                <a href="{{ route('works.edit', $work->id) }}" class="btn btn-warning">
                  <i class="bi bi-pencil"></i> Modifica
                </a>
                <a href="{{ route('works.index') }}" class="btn btn-secondary">
                  <i class="bi bi-arrow-left"></i> Indietro
                </a>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Colonna destra con la mappa -->
        <div class="col-lg-6">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">Visualizzazione Mappa</h5>
              <div class="map-container" style="height: 400px; width: 100%;">
                <iframe 
                  width="100%" 
                  height="100%" 
                  frameborder="0" 
                  style="border:0" 
                  src="https://www.google.com/maps/embed/v1/place?key={{ config('services.google_maps.api_key') }}&q={{ number_format($work->latitude_destinazione, 6, '.', '') }},{{ number_format($work->longitude_destinazione, 6, '.', '') }}&zoom=15" 
                  allowfullscreen>
                </iframe>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Sezione Ricevute -->
      <div class="row mt-4">
        <div class="col-12">
          <div class="card shadow">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
              <h6 class="m-0 font-weight-bold text-primary">Ricevute</h6>
              <a href="{{ route('admin.ricevute.create', $work->id) }}" class="btn btn-sm btn-success">
                <i class="bi bi-plus-lg"></i> Crea Ricevuta
              </a>
            </div>
            <div class="card-body">
              @if($work->ricevute && $work->ricevute->count() > 0)
                <div class="table-responsive">
                  <table id="workReceiptsTable" class="table table-bordered table-hover">                    <thead class="thead-light">
                      <tr>
                        <th>Numero Ricevuta</th>
                        <th>Nome Ricevente</th>
                        <th>Fattura</th>
                        <th>Pagamento</th>
                        <th>Somma Pagata</th>
                        <th class="datetime-column">Data Creazione</th>
                        <th>Firma</th>
                        <th>Bolla</th>
                        <th>Azioni</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($work->ricevute as $ricevuta)
                        <tr>
                          <td>{{ $ricevuta->numero_ricevuta }}</td>
                          <td>{{ $ricevuta->nome_ricevente }}</td>
                          <td>
                            @if($ricevuta->fattura)
                              <span class="badge badge-success">Sì</span>
                            @else
                              <span class="badge badge-secondary">No</span>
                            @endif
                          </td>
                          <td>
                            @if($ricevuta->pagamento_effettuato)
                              <span class="badge badge-success">Effettuato</span>
                            @else
                              <span class="badge badge-warning">Non effettuato</span>
                            @endif
                          </td>
                          <td>
                            @if($ricevuta->somma_pagamento)
                              {{ number_format($ricevuta->somma_pagamento, 2, ',', '.') }} €
                            @else
                              -
                            @endif
                          </td>
                          <td class="datetime-column">@formatDateTime($ricevuta->created_at)</td>
                          <td>
                            @if(Str::startsWith($ricevuta->firma_base64, 'data:image'))
                              <!-- Immagine piccola visualizzabile direttamente -->
                              <div style="max-width: 150px; margin: 0 auto;">
                                <img src="{{ $ricevuta->firma_base64 }}" alt="Firma" class="img-fluid img-thumbnail">
                              </div>

                            @else
                              {{ Str::limit($ricevuta->firma_base64, 30) }}
                            @endif
                          </td>                          <td>
                            @if($ricevuta->foto_bolla)
                              <a href="{{ route('ricevute.bolle.view', $ricevuta->id) }}" target="_blank" class="btn btn-sm btn-info">
                                Visualizza Bolla
                              </a>
                            @else
                              <span class="text-muted">Nessuna bolla</span>
                            @endif
                          </td>
                          <td>
                            <a href="{{ route('admin.ricevute.edit', $ricevuta->id) }}" class="btn btn-sm btn-warning" title="Modifica ricevuta">
                              <i class="bi bi-pencil"></i> Modifica
                            </a>
                            <a href="{{ route('ricevute.pdf', $ricevuta->id) }}" class="btn btn-sm btn-danger" target="_blank" title="Scarica PDF">
                              <i class="fas fa-file-pdf"></i> PDF
                            </a>
                            @if($work->customer && $work->customer->email)
                              <form action="{{ route('ricevute.send-email', $ricevuta->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary" title="Invia fattura via email a {{ $work->customer->email }}"
                                        onclick="return confirm('Inviare la fattura via email a {{ $work->customer->email }}?');">
                                  <i class="bi bi-envelope"></i> Invia Fattura
                                </button>
                              </form>
                            @endif
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @else
                <div class="alert alert-info">
                  Nessuna ricevuta disponibile per questo lavoro.
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>

      <!-- Sezione Borderò (solo Lavoro Servizi) -->
      @if($work->tipo_lavoro === 'Servizi')
      <div class="row mt-4">
        <div class="col-12">
          <div class="card shadow">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
              <h6 class="m-0 font-weight-bold text-primary">Borderò</h6>
              <div class="d-flex gap-2">
                <a href="{{ route('admin.bordero.edit', $work->id) }}" class="btn btn-sm btn-success">
                  <i class="bi bi-{{ $work->bordero ? 'pencil' : 'plus-lg' }}"></i> {{ $work->bordero ? 'Modifica' : 'Crea Borderò' }}
                </a>
                @if($work->bordero)
                  <a href="{{ route('bordero.pdf', $work->id) }}" target="_blank" class="btn btn-sm btn-danger">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                  </a>
                @endif
              </div>
            </div>
            <div class="card-body">
              @if($work->bordero)
                @php
                  $borderoBadge = match($work->bordero->status) {
                      'Completo' => 'success',
                      'Non realizzabile' => 'danger',
                      default => 'warning',
                  };
                @endphp
                <p><strong>Status:</strong> <span class="badge bg-{{ $borderoBadge }}">{{ $work->bordero->status }}</span></p>

                @if($work->bordero->pezzi->isNotEmpty())
                  <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                      <thead class="table-dark">
                        <tr>
                          <th>Nome Pezzo</th>
                          <th class="text-end">Quantità</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($work->bordero->pezzi as $riga)
                          <tr>
                            <td>{{ $riga->nome_pezzo }}</td>
                            <td class="text-end">{{ $riga->quantita }}</td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @else
                  <p class="text-muted">Nessun pezzo registrato.</p>
                @endif

                <p class="mb-0"><strong>Note Tecniche:</strong><br>{{ $work->bordero->note_tecniche ?: '—' }}</p>
              @else
                <div class="alert alert-info mb-0">
                  Nessun borderò creato per questo lavoro.
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>  // Script per visualizzare la firma nel modal e inizializzare DataTable
  $(document).ready(function() {
    $('.view-signature').on('click', function() {
      var signatureData = $(this).data('signature');
      $('#signatureImage').attr('src', signatureData);
    });
    
    // Inizializza DataTable con ordinamento per data
    if ($('#workReceiptsTable').length && !$.fn.dataTable.isDataTable('#workReceiptsTable')) {
      $('#workReceiptsTable').DataTable({
        order: [[5, 'desc']], // Ordina per data creazione decrescente
        columnDefs: [
          {
            targets: 5, // Colonna datetime (0-based index)
            type: 'date-eu-time' // Usa il tipo date-eu-time per l'ordinamento con ora e minuti
          }
        ]
      });
    }
  });
</script>
@endsection
