@extends('layouts.dashboard')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-gray-800">Dettagli Lavoro #{{ $work->id }}</h1>
            <div class="d-flex gap-2">
                @if($work->workers->contains($worker->id))
                    <a href="{{ route('worker.ricevute.create', $work->id) }}" class="btn btn-success">
                        <i class="bi bi-receipt"></i> Crea Ricevuta
                    </a>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#incassoLavoroModal">
                        <i class="bi bi-cash-coin"></i> Incasso Lavoro
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#spesaLavoroModal">
                        <i class="bi bi-currency-euro"></i> Spesa Lavoro
                    </button>
                    @if($work->tipo_lavoro === 'Servizi')
                        @if($work->bordero)
                            <a href="{{ route('worker.bordero.edit', $work->id) }}" class="btn btn-info">
                                <i class="bi bi-clipboard-check"></i> Vedi/Modifica Borderò
                            </a>
                            <form action="{{ route('worker.bordero.send', $work->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-envelope"></i> Invia Borderò a Cliente
                                </button>
                            </form>
                        @else
                            <a href="{{ route('worker.bordero.edit', $work->id) }}" class="btn btn-warning">
                                <i class="bi bi-clipboard-plus"></i> Creazione Borderò
                            </a>
                        @endif
                    @endif
                @endif
                <a href="{{ route('worker.jobs') }}" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Torna all'elenco
                </a>
            </div>
        </div>
        
        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif
        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($work->workers->contains($worker->id))
        <div class="row mb-4">
            <div class="col-lg-4 mb-3">
                <form action="{{ route('worker.jobs.status', $work->id) }}" method="POST" class="w-100">
                    @csrf
                    <input type="hidden" name="status_lavoro" value="Lavoro Iniziato">
                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-play-fill"></i> Lavoro Iniziato
                    </button>
                </form>
            </div>
            <div class="col-lg-4 mb-3">
                <form action="{{ route('worker.jobs.status', $work->id) }}" method="POST" class="w-100">
                    @csrf
                    <input type="hidden" name="status_lavoro" value="Lavoro Completato">
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="bi bi-check-circle"></i> Lavoro Completato
                    </button>
                </form>
            </div>
            <div class="col-lg-4 mb-3">
                <form action="{{ route('worker.jobs.status', $work->id) }}" method="POST" class="w-100">
                    @csrf
                    <input type="hidden" name="status_lavoro" value="Lavoro Annullato">
                    <button type="submit" class="btn btn-danger btn-lg w-100" onclick="return confirm('Sei sicuro di voler annullare questo lavoro?');">
                        <i class="bi bi-x-circle"></i> Lavoro Annullato
                    </button>
                </form>
            </div>
        </div>
        @endif
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Informazioni Lavoro</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <tr>
                                    <th style="width: 30%">ID Lavoro:</th>
                                    <td>{{ $work->id }}</td>
                                </tr>
                                <tr>
                                    <th>Tipo Lavoro:</th>
                                    <td>{{ $work->tipo_lavoro }}</td>
                                </tr>
                                <tr>
                                    <th>Stato:</th>
                                    <td>
                                        @php
                                            $status = $work->status_lavoro;
                                            $statusBadge = 'secondary';
                                            if ($status === 'Preso in Carico') $statusBadge = 'info';
                                            if ($status === 'Lavoro Iniziato') $statusBadge = 'primary';
                                            if ($status === 'Lavoro Completato' || $status === 'Concluso') $statusBadge = 'success';
                                            if ($status === 'Lavoro Annullato') $statusBadge = 'danger';
                                        @endphp
                                        <span class="badge bg-{{ $statusBadge }}">{{ $status ?? 'In Sospeso' }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Data Esecuzione:</th>
                                    <td>{{ $work->data_esecuzione ?? 'Non pianificato' }}</td>
                                </tr>
                                <tr>
                                    <th>Materiale:</th>
                                    <td>{{ $work->materiale }}</td>
                                </tr>
                                <tr>
                                    <th>Codice CER:</th>
                                    <td>{{ $work->codice_eer ?? 'N/A' }}</td>
                                </tr>
                                @if($work->note)
                                <tr>
                                    <th>Note:</th>
                                    <td>{{ $work->note }}</td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Dati Cliente</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <tr>
                                    <th style="width: 30%">Cliente:</th>
                                    <td>{{ $work->customer->ragione_sociale ?? $work->customer->full_name }}</td>
                                </tr>
                                <tr>
                                    <th>Indirizzo:</th>
                                    <td>{{ $work->customer->address }}</td>
                                </tr>
                                <tr>
                                    <th>Telefono:</th>
                                    <td>{{ $work->customer->phone }}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td>{{ $work->customer->email }}</td>
                                </tr>
                                @if($work->customer->codice_fiscale)
                                <tr>
                                    <th>Codice Fiscale:</th>
                                    <td>{{ $work->customer->codice_fiscale }}</td>
                                </tr>
                                @endif
                                @if($work->customer->partita_iva)
                                <tr>
                                    <th>Partita IVA:</th>
                                    <td><strong>{{ $work->customer->partita_iva }}</strong></td>
                                </tr>
                                @endif
                                <tr>
                                    <th>Costo Lavoro:</th>
                                    <td>{{ $work->costo_lavoro }}</td>
                                </tr>
                                <tr>
                                    <th>Modalità Pagamento:</th>
                                    <td>{{ $work->modalita_pagamento }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Indirizzo di Partenza</h6>
                    </div>
                    <div class="card-body">
                        @if($work->tipo_lavoro !== 'Servizi')
                            <p><strong>Nome:</strong> {{ $work->nome_partenza ?? 'N/A' }}</p>
                        @endif
                        <p><strong>Indirizzo:</strong> {{ $work->indirizzo_partenza ?? 'N/A' }}</p>
                        
                        @if($work->latitude_partenza && $work->longitude_partenza)
                            <div id="map-partenza" style="height: 250px; width: 100%;"></div>
                        @endif
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">{{ $work->tipo_lavoro === 'Servizi' ? 'Indirizzo Intervento' : 'Indirizzo di Destinazione' }}</h6>
                    </div>
                    <div class="card-body">
                        @if($work->tipo_lavoro === 'Servizi')
                            {{-- ponytail: per Servizi l'indirizzo intervento non ha deposito/cantiere --}}
                        @elseif($work->nome_destinazione === 'deposito' && $work->deposit)
                            @include('works.partials.discarica', ['deposit' => $work->deposit])
                        @elseif($work->nome_destinazione === 'cantiere' && $work->warehouseDestinazione)
                            <p>
                                <strong>Cantiere:</strong>
                                {{ $work->warehouseDestinazione->nome_sede }}
                            </p>
                        @else
                            <p><strong>Nome:</strong> {{ $work->nome_destinazione }}</p>
                        @endif
                        <p><strong>Indirizzo:</strong> {{ $work->indirizzo_destinazione ?? 'N/A' }}</p>
                        
                        @if($work->latitude_destinazione && $work->longitude_destinazione)
                            <div id="map-destinazione" style="height: 250px; width: 100%;"></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(($work->latitude_partenza && $work->longitude_partenza) || ($work->latitude_destinazione && $work->longitude_destinazione))
        <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.api_key') }}&callback=initMaps" async defer></script>
        <script>
            function initMaps() {
                @if($work->latitude_partenza && $work->longitude_partenza)
                    var partenzaLatLng = {lat: {{ $work->latitude_partenza }}, lng: {{ $work->longitude_partenza }}};
                    var mapPartenza = new google.maps.Map(document.getElementById('map-partenza'), {
                        zoom: 15,
                        center: partenzaLatLng
                    });
                    
                    var markerPartenza = new google.maps.Marker({
                        position: partenzaLatLng,
                        map: mapPartenza,
                        title: '{{ $work->nome_partenza }}'
                    });
                @endif
                
                @if($work->latitude_destinazione && $work->longitude_destinazione)
                    var destinazioneLatLng = {lat: {{ $work->latitude_destinazione }}, lng: {{ $work->longitude_destinazione }}};
                    var mapDestinazione = new google.maps.Map(document.getElementById('map-destinazione'), {
                        zoom: 15,
                        center: destinazioneLatLng
                    });
                    
                    var markerDestinazione = new google.maps.Marker({
                        position: destinazioneLatLng,
                        map: mapDestinazione,
                        title: '{{ $work->nome_destinazione }}'
                    });
                @endif
            }
        </script>
    @endif

@if($work->workers->contains($worker->id))
<!-- Modal Incasso Lavoro -->
<div class="modal fade" id="incassoLavoroModal" tabindex="-1" aria-labelledby="incassoLavoroModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="incassoLavoroModalLabel">
                    <i class="bi bi-cash-coin"></i> Incasso Lavoro
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <form action="{{ route('worker.jobs.incasso.store', $work->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="importo_incasso" class="form-label">Somma incassata (€) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">€</span>
                            <input type="number" class="form-control" id="importo_incasso" name="importo" step="0.01" min="0.01" value="{{ $work->costo_lavoro > 0 ? number_format($work->costo_lavoro, 2, '.', '') : '' }}" required>
                        </div>
                        <small class="text-muted">Entra nel tuo Fondo Cassa (contanti).</small>
                    </div>
                    <div class="mb-3">
                        <label for="causale_incasso" class="form-label">Causale <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="causale_incasso" name="causale" maxlength="255" value="Incasso lavoro" required>
                        <small class="text-muted">Verrà aggiunto automaticamente: Lavoro #{{ $work->id }} ({{ $work->customer ? ($work->customer->ragione_sociale ?? $work->customer->full_name) : '' }})</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save"></i> Registra Incasso
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Spesa Lavoro -->
<div class="modal fade" id="spesaLavoroModal" tabindex="-1" aria-labelledby="spesaLavoroModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="spesaLavoroModalLabel">
                    <i class="bi bi-currency-euro"></i> Spesa Lavoro
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <form action="{{ route('worker.jobs.spesa.store', $work->id) }}" method="POST" id="spesaLavoroForm">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="metodo_pagamento_spesa" class="form-label">Fonte <span class="text-danger">*</span></label>
                        <select class="form-select" id="metodo_pagamento_spesa" name="metodo_pagamento" required>
                            <option value="">Seleziona fonte...</option>
                            <option value="contanti">Fondo Cassa (€ {{ number_format($worker->fondo_cassa, 2, ',', '.') }})</option>
                            @if($carteAssegnate->isNotEmpty())
                                @if($carteAssegnate->count() === 1)
                                    @php $carta = $carteAssegnate->first(); @endphp
                                    <option value="carta" data-card-id="{{ $carta->id }}">
                                        Carta Prepagata {{ substr($carta->numero_carta, 0, 4) }} **** {{ substr($carta->numero_carta, -4) }}
                                        (€ {{ number_format($carta->fondo_carta, 2, ',', '.') }})
                                    </option>
                                @else
                                    <option value="carta">Carta Prepagata (seleziona sotto)</option>
                                @endif
                            @endif
                        </select>
                    </div>

                    @if($carteAssegnate->count() > 1)
                    <div class="mb-3" id="cartaSelectContainer" style="display:none;">
                        <label for="credit_card_id_spesa" class="form-label">Seleziona Carta <span class="text-danger">*</span></label>
                        <select class="form-select" id="credit_card_id_spesa">
                            <option value="">Seleziona carta...</option>
                            @foreach($carteAssegnate as $carta)
                                <option value="{{ $carta->id }}" data-saldo="{{ $carta->fondo_carta }}">
                                    Carta #{{ $carta->id }} –
                                    {{ substr($carta->numero_carta, 0, 4) }} **** {{ substr($carta->numero_carta, -4) }}
                                    (€ {{ number_format($carta->fondo_carta, 2, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <input type="hidden" id="credit_card_id_hidden" name="credit_card_id" value="">

                    <div class="mb-3">
                        <label for="importo_spesa" class="form-label">Somma (€) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">€</span>
                            <input type="number" class="form-control" id="importo_spesa" name="importo" step="0.01" min="0.01" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="causale_spesa" class="form-label">Causale <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="causale_spesa" name="causale" rows="3" required></textarea>
                        <small class="text-muted">Verrà aggiunto automaticamente: Lavoro #{{ $work->id }} ({{ $work->customer ? ($work->customer->ragione_sociale ?? $work->customer->full_name) : '' }})</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-save"></i> Registra Spesa
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const metodoPagamento = document.getElementById('metodo_pagamento_spesa');
        const hiddenCardId = document.getElementById('credit_card_id_hidden');
        @if($carteAssegnate->count() > 1)
        const cartaSelectContainer = document.getElementById('cartaSelectContainer');
        const cartaSelect = document.getElementById('credit_card_id_spesa');
        @endif

        metodoPagamento.addEventListener('change', function () {
            const val = this.value;
            if (val === 'carta') {
                @if($carteAssegnate->count() === 1)
                    hiddenCardId.value = this.options[this.selectedIndex].dataset.cardId || '';
                @else
                    cartaSelectContainer.style.display = 'block';
                    hiddenCardId.value = '';
                @endif
            } else {
                @if($carteAssegnate->count() > 1)
                    cartaSelectContainer.style.display = 'none';
                @endif
                hiddenCardId.value = '';
            }
        });

        @if($carteAssegnate->count() > 1)
        cartaSelect.addEventListener('change', function () {
            hiddenCardId.value = this.value;
        });
        @endif
    });
</script>
@endif
@endsection 
