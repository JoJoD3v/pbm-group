{{-- Scalo da pacchetto viaggi: visibile solo se il cliente selezionato ha pacchetti con viaggi residui --}}
@php($pacchettoSelezionato = old('customer_pacchetto_id', $selectedPacchetto ?? null))
<div class="mb-3 border rounded p-2 bg-light" id="pacchetto_section" style="display:none;">
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="scala_pacchetto" @checked($pacchettoSelezionato)>
    <label class="form-check-label" for="scala_pacchetto">Scala questo lavoro da un pacchetto del cliente</label>
  </div>
  <select name="customer_pacchetto_id" id="customer_pacchetto_id" class="form-select form-select-sm mt-2" disabled></select>
  <small class="text-muted">Il lavoro scalato da pacchetto ha costo 0 €.</small>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var acquisti = @json($acquistiPacchetti);
  var selezionato = @json($pacchettoSelezionato ? (int) $pacchettoSelezionato : null);
  var customer = document.getElementById('customer_id');
  var section = document.getElementById('pacchetto_section');
  var check = document.getElementById('scala_pacchetto');
  var select = document.getElementById('customer_pacchetto_id');
  var costo = document.getElementById('costo_lavoro');

  function aggiornaCosto() {
    var attivo = check.checked && section.style.display !== 'none';
    select.disabled = !attivo;
    costo.readOnly = attivo;
    if (attivo) {
      costo.value = 0;
      costo.dispatchEvent(new Event('input', { bubbles: true }));
    }
  }

  function aggiornaPacchetti() {
    var lista = acquisti[customer.value] || [];
    select.innerHTML = '';
    lista.forEach(function (a) {
      var opt = new Option(a.label, a.id, false, a.id === selezionato);
      select.add(opt);
    });
    section.style.display = lista.length ? '' : 'none';
    if (!lista.length) check.checked = false;
    aggiornaCosto();
  }

  customer.addEventListener('change', aggiornaPacchetti);
  check.addEventListener('change', aggiornaCosto);
  aggiornaPacchetti();
});
</script>
