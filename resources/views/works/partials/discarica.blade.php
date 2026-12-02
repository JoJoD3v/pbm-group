{{-- Dati completi impianto di smaltimento (scheda discarica). Richiede $deposit. --}}
<p><strong>Impianto smaltimento:</strong> {{ $deposit->name }}</p>
@if($deposit->address)
    <p><strong>Indirizzo impianto:</strong> {{ $deposit->address }}</p>
@endif
@if($deposit->piva)
    <p><strong>P. IVA:</strong> <strong>{{ $deposit->piva }}</strong></p>
@endif
@if($deposit->tipo)
    <p><strong>Tipo:</strong> {{ $deposit->tipo }}</p>
@endif
@if($deposit->destinazione)
    <p><strong>Destinazione:</strong> {{ $deposit->destinazione }}</p>
@endif
@if($deposit->n_aut_comunicazione)
    <p><strong>N. Aut. Comunicazione:</strong> {{ $deposit->n_aut_comunicazione }}</p>
@endif
@if($deposit->numero_iscrizione_albo)
    <p><strong>Numero Iscrizione Albo:</strong> {{ $deposit->numero_iscrizione_albo }}</p>
@endif
@if($deposit->data_scadenza)
    <p><strong>Scadenza autorizzazione:</strong>
        <span class="{{ $deposit->data_scadenza->isPast() ? 'text-danger fw-bold' : '' }}">{{ $deposit->data_scadenza->format('d/m/Y') }}</span>
    </p>
@endif
