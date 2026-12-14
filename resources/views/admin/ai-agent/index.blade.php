@extends('layouts.dashboard')

@section('content')
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="bi bi-robot"></i> Teppy <small class="text-muted h6">l'agente AI di Tep SRL</small></h1>
    <button type="button" id="ai-reset" class="btn btn-outline-secondary btn-sm">Nuova conversazione</button>
</div>

@unless($configured)
    <div class="alert alert-warning">ANTHROPIC_API_KEY non configurata nel file .env: Teppy non può rispondere.</div>
@endunless

<div class="card shadow mb-4">
    <div class="card-body">
        <div id="ai-log" class="mb-3" style="height: 60vh; overflow-y: auto;">
            <div class="text-muted small">
                Chiedi informazioni sui dati (es. "quanti trasporti ho fatto questa settimana?") oppure di creare/modificare
                lavori, clienti e assegnazioni. Ogni modifica ti verrà mostrata prima e partirà solo se confermi.
                Le cancellazioni non sono possibili da qui.
            </div>
        </div>

        <div id="ai-pending" class="alert alert-warning d-none">
            <strong>Operazioni da confermare:</strong>
            <div id="ai-pending-list" class="my-2" style="white-space: pre-wrap;"></div>
            <button type="button" class="btn btn-success btn-sm" data-approve="1">Conferma</button>
            <button type="button" class="btn btn-outline-danger btn-sm" data-approve="0">Annulla</button>
        </div>

        <form id="ai-form" class="d-flex gap-2">
            <textarea id="ai-input" class="form-control" rows="2" maxlength="4000" placeholder="Scrivi una richiesta…" required></textarea>
            <button type="submit" class="btn btn-primary" id="ai-send">Invia</button>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const csrf = @json(csrf_token());
    const urls = {
        message: @json(route('admin.ai-agent.message')),
        confirm: @json(route('admin.ai-agent.confirm')),
        reset: @json(route('admin.ai-agent.reset')),
    };
    const log = document.getElementById('ai-log');
    const form = document.getElementById('ai-form');
    const input = document.getElementById('ai-input');
    const send = document.getElementById('ai-send');
    const pendingBox = document.getElementById('ai-pending');
    const pendingList = document.getElementById('ai-pending-list');

    function bubble(text, who) {
        const div = document.createElement('div');
        div.className = 'p-2 mb-2 rounded ' + ({
            user: 'bg-primary text-white ms-auto',
            agent: 'bg-light border',
            error: 'alert alert-danger',
            info: 'text-muted small fst-italic',
        })[who];
        div.style.whiteSpace = 'pre-wrap';
        div.style.maxWidth = '85%';
        div.textContent = text;
        log.appendChild(div);
        log.scrollTop = log.scrollHeight;
        return div;
    }

    function busy(on) {
        send.disabled = on;
        input.disabled = on || !pendingBox.classList.contains('d-none');
        pendingBox.querySelectorAll('button').forEach(b => b.disabled = on);
    }

    async function post(url, body) {
        busy(true);
        const wait = bubble('Sto lavorando…', 'info');
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: JSON.stringify(body),
            });
            const data = await res.json().catch(() => ({}));
            wait.remove();
            if (!res.ok) {
                bubble(data.error || data.message || ('Errore ' + res.status), 'error');
                return;
            }
            if (data.reply) bubble(data.reply, 'agent');
            if (data.pending && data.pending.length) {
                pendingList.textContent = data.pending.join('\n\n');
                pendingBox.classList.remove('d-none');
            } else {
                pendingBox.classList.add('d-none');
            }
        } catch (e) {
            wait.remove();
            bubble('Errore di rete: ' + e.message, 'error');
        } finally {
            busy(false);
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        bubble(text, 'user');
        input.value = '';
        post(urls.message, {message: text});
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    pendingBox.querySelectorAll('button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const approve = btn.dataset.approve === '1';
            bubble(approve ? 'Confermato.' : 'Annullato.', 'info');
            pendingBox.classList.add('d-none');
            post(urls.confirm, {approve: approve});
        });
    });

    document.getElementById('ai-reset').addEventListener('click', async function () {
        await fetch(urls.reset, {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
        log.querySelectorAll(':scope > div:not(:first-child)').forEach(d => d.remove());
        pendingBox.classList.add('d-none');
        busy(false);
    });
})();
</script>
@endsection
