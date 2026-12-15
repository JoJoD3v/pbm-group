@extends('layouts.dashboard')

@section('content')
<style>
    .ai-chat { display: flex; flex-direction: column; height: calc(100vh - 7.5rem); min-height: 420px; border: 0; border-radius: 1rem; overflow: hidden; }
    .ai-head { display: flex; align-items: center; gap: .75rem; padding: .85rem 1.25rem; background: linear-gradient(90deg, var(--blu-grafite), var(--marrone-scuro)); color: #fff; }
    .ai-head .ai-avatar { width: 2.5rem; height: 2.5rem; font-size: 1.25rem; box-shadow: 0 0 0 3px rgba(255,255,255,.15); }
    .ai-head .ai-status { font-size: .75rem; opacity: .8; }
    .ai-head .ai-status::before { content: ''; display: inline-block; width: .5rem; height: .5rem; border-radius: 50%; background: #4ade80; margin-right: .35rem; animation: ai-pulse 2s infinite; }
    .ai-log { flex: 1 1 auto; overflow-y: auto; padding: 1.25rem; background: #f6f7f9; scroll-behavior: smooth; }
    .ai-row { display: flex; align-items: flex-end; gap: .5rem; margin-bottom: .9rem; animation: ai-in .35s cubic-bezier(.2,.8,.2,1) both; }
    .ai-row.user { flex-direction: row-reverse; }
    .ai-avatar { flex: 0 0 auto; width: 2rem; height: 2rem; border-radius: 50%; display: grid; place-items: center; background: var(--arancio-mezzo); color: #fff; font-size: 1rem; }
    .ai-bubble { max-width: min(75%, 46rem); padding: .65rem .95rem; border-radius: 1.1rem; line-height: 1.5; word-wrap: break-word; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
    .ai-row.agent .ai-bubble { background: #fff; border-bottom-left-radius: .3rem; }
    .ai-row.user .ai-bubble { background: var(--arancio-mezzo); color: #fff; border-bottom-right-radius: .3rem; white-space: pre-wrap; }
    .ai-row.error .ai-bubble { background: #fdecec; color: #9b1c1c; border: 1px solid #f5c2c2; }
    .ai-time { font-size: .7rem; color: #9ca3af; margin-top: .2rem; }
    .ai-row.user .ai-time { text-align: right; }
    .ai-note { text-align: center; font-size: .78rem; color: #6b7280; margin: .25rem 0 .9rem; animation: ai-in .3s ease both; }
    .ai-note span { background: #e9ebef; padding: .2rem .7rem; border-radius: 1rem; }
    .ai-bubble p { margin: 0 0 .5rem; } .ai-bubble p:last-child { margin-bottom: 0; }
    .ai-bubble ul, .ai-bubble ol { margin: .25rem 0 .5rem; padding-left: 1.2rem; }
    .ai-bubble code { background: #f1f2f4; padding: .05rem .3rem; border-radius: .25rem; font-size: .85em; color: #b4501a; }
    .ai-bubble pre { background: #1f2937; color: #e5e7eb; padding: .6rem .8rem; border-radius: .5rem; overflow-x: auto; font-size: .82em; margin: .4rem 0; }
    .ai-bubble pre code { background: none; color: inherit; padding: 0; }
    .ai-bubble table { font-size: .85em; margin: .4rem 0; border-collapse: collapse; display: block; overflow-x: auto; }
    .ai-bubble th, .ai-bubble td { border: 1px solid #e5e7eb; padding: .25rem .5rem; white-space: nowrap; }
    .ai-bubble th { background: #f6f7f9; }
    .ai-typing .ai-bubble { display: inline-flex; gap: .3rem; padding: .85rem 1rem; }
    .ai-typing i { width: .45rem; height: .45rem; border-radius: 50%; background: #9ca3af; animation: ai-dot 1.2s infinite ease-in-out; }
    .ai-typing i:nth-child(2) { animation-delay: .15s; } .ai-typing i:nth-child(3) { animation-delay: .3s; }
    .ai-welcome { max-width: 34rem; margin: 2rem auto; text-align: center; color: #6b7280; animation: ai-in .5s ease both; }
    .ai-welcome .ai-avatar { width: 3.5rem; height: 3.5rem; font-size: 1.7rem; margin: 0 auto .75rem; animation: ai-float 3s ease-in-out infinite; }
    .ai-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; margin-top: 1rem; }
    .ai-chips button { border: 1px solid #e5e7eb; background: #fff; border-radius: 1rem; padding: .3rem .8rem; font-size: .82rem; color: #374151; transition: all .15s; }
    .ai-chips button:hover { border-color: var(--arancio-mezzo); color: var(--arancio-mezzo); transform: translateY(-1px); }
    .ai-pending { margin: 0 1rem .75rem; padding: .9rem 1rem; border-radius: .9rem; background: #fff8eb; border: 1px solid #f5d9a8; animation: ai-up .3s cubic-bezier(.2,.8,.2,1) both; }
    .ai-pending-list { white-space: pre-wrap; font-size: .88rem; max-height: 30vh; overflow-y: auto; margin: .5rem 0 .75rem; }
    .ai-form { display: flex; gap: .5rem; align-items: flex-end; padding: .75rem 1rem; border-top: 1px solid #eceef1; background: #fff; }
    .ai-form textarea { resize: none; border-radius: 1.2rem; padding: .55rem 1rem; max-height: 9rem; overflow-y: hidden; }
    .ai-form textarea:focus { border-color: var(--arancio-mezzo); box-shadow: 0 0 0 .2rem rgba(209,120,37,.15); }
    .ai-send { width: 2.6rem; height: 2.6rem; border-radius: 50%; border: 0; background: var(--arancio-mezzo); color: #fff; flex: 0 0 auto; transition: transform .15s, opacity .15s; }
    .ai-send:hover:not(:disabled) { transform: scale(1.08); }
    .ai-send:disabled { opacity: .45; }
    @keyframes ai-in { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    @keyframes ai-up { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
    @keyframes ai-dot { 0%, 80%, 100% { transform: scale(.6); opacity: .4; } 40% { transform: scale(1); opacity: 1; } }
    @keyframes ai-pulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
    @keyframes ai-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
    @media (prefers-reduced-motion: reduce) { .ai-chat *, .ai-chat *::before { animation: none !important; transition: none !important; scroll-behavior: auto !important; } }
    @media (max-width: 767.98px) { .ai-chat { height: calc(100vh - 8rem); } .ai-bubble { max-width: 85%; } }
</style>

@unless($configured)
    <style>.ai-chat { height: calc(100vh - 12rem); }</style>
    <div class="alert alert-warning">ANTHROPIC_API_KEY non configurata nel file .env: Teppy non può rispondere.</div>
@endunless

<div class="card shadow ai-chat">
    <div class="ai-head">
        <div class="ai-avatar"><i class="bi bi-robot"></i></div>
        <div class="flex-grow-1 text-truncate">
            <div class="fw-bold">Teppy</div>
            <div class="ai-status">l'agente AI di Tep SRL</div>
        </div>
        <a href="{{ route('admin.ai-agent.history') }}" class="btn btn-sm btn-outline-light rounded-pill flex-shrink-0" title="Storico conversazioni"><i class="bi bi-clock-history"></i><span class="d-none d-md-inline"> Storico</span></a>
        <button type="button" id="ai-reset" class="btn btn-sm btn-outline-light rounded-pill flex-shrink-0" title="Nuova conversazione"><i class="bi bi-arrow-counterclockwise"></i><span class="d-none d-sm-inline"> Nuova conversazione</span></button>
    </div>

    <div id="ai-log" class="ai-log">
        <div class="ai-welcome" id="ai-welcome">
            <div class="ai-avatar"><i class="bi bi-robot"></i></div>
            <div class="fw-bold text-dark mb-1">Ciao, sono Teppy!</div>
            Chiedimi dati del gestionale oppure di creare e modificare lavori, clienti e assegnazioni.
            Ogni modifica ti verrà mostrata prima e partirà solo se confermi. Le cancellazioni non sono possibili da qui.
            <div class="small mt-2" style="opacity:.75"><i class="bi bi-info-circle"></i> Le conversazioni vengono salvate per {{ \App\Models\AiMessage::RETENTION_DAYS }} giorni per migliorare Teppy.</div>
            <div class="ai-chips">
                <button type="button">Quali lavori di domani non sono assegnati?</button>
                <button type="button">Quanti trasporti abbiamo fatto questa settimana?</button>
                <button type="button">Saldo cassa degli operai questo mese</button>
            </div>
        </div>
    </div>

    <div id="ai-pending" class="ai-pending d-none">
        <strong><i class="bi bi-exclamation-triangle-fill text-warning"></i> Operazioni da confermare</strong>
        <div id="ai-pending-list" class="ai-pending-list"></div>
        <button type="button" class="btn btn-success btn-sm rounded-pill px-3" data-approve="1"><i class="bi bi-check-lg"></i> Conferma</button>
        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" data-approve="0"><i class="bi bi-x-lg"></i> Annulla</button>
    </div>

    <form id="ai-form" class="ai-form">
        <textarea id="ai-input" class="form-control" rows="1" maxlength="4000" placeholder="Chiedi a Teppy…" required></textarea>
        <button type="submit" class="ai-send" id="ai-send" title="Invia"><i class="bi bi-send-fill"></i></button>
    </form>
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
    const welcome = document.getElementById('ai-welcome');

    // ponytail: mini-markdown (grassetto, corsivo, codice, elenchi, tabelle). Il testo viene
    // prima escapato: nessun HTML proveniente dal modello o dal DB arriva mai nel DOM.
    function esc(s) {
        return s.replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[c]);
    }
    function inline(s) {
        return s
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[\s(])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
    }
    function md(text) {
        const blocks = [];
        // blocchi di codice ``` messi da parte prima del resto
        text = esc(text).replace(/```[a-z]*\n?([\s\S]*?)```/g, (_, code) => {
            blocks.push('<pre><code>' + code.replace(/\n$/, '') + '</code></pre>');
            return '\u0000' + (blocks.length - 1) + '\u0000';
        });
        const out = [];
        let list = null, table = null, para = [];
        const flushPara = () => { if (para.length) { out.push('<p>' + para.map(inline).join('<br>') + '</p>'); para = []; } };
        const flushList = () => { if (list) { out.push('<' + list.tag + '>' + list.items.map(i => '<li>' + inline(i) + '</li>').join('') + '</' + list.tag + '>'); list = null; } };
        const flushTable = () => {
            if (!table) return;
            const rows = table.filter(r => !/^\s*\|?\s*:?-{2,}/.test(r));
            const cells = r => r.trim().replace(/^\||\|$/g, '').split('|').map(c => inline(c.trim()));
            out.push('<table>' + rows.map((r, i) => '<tr>' + cells(r).map(c => i === 0 ? '<th>' + c + '</th>' : '<td>' + c + '</td>').join('') + '</tr>').join('') + '</table>');
            table = null;
        };
        const flushAll = () => { flushPara(); flushList(); flushTable(); };

        text.split('\n').forEach(line => {
            let m;
            if (/^\u0000\d+\u0000$/.test(line.trim())) { flushAll(); out.push(blocks[+line.trim().slice(1, -1)]); }
            else if (/^\s*\|.*\|\s*$/.test(line)) { flushPara(); flushList(); (table = table || []).push(line); }
            else if ((m = line.match(/^\s*(?:[-*•])\s+(.*)/))) { flushPara(); flushTable(); if (!list || list.tag !== 'ul') { flushList(); list = {tag: 'ul', items: []}; } list.items.push(m[1]); }
            else if ((m = line.match(/^\s*\d+[.)]\s+(.*)/))) { flushPara(); flushTable(); if (!list || list.tag !== 'ol') { flushList(); list = {tag: 'ol', items: []}; } list.items.push(m[1]); }
            else if ((m = line.match(/^#{1,6}\s+(.*)/))) { flushAll(); out.push('<p><strong>' + inline(m[1]) + '</strong></p>'); }
            else if (!line.trim()) { flushAll(); }
            else { flushList(); flushTable(); para.push(line); }
        });
        flushAll();
        return out.join('');
    }

    const now = () => new Date().toLocaleTimeString('it-IT', {hour: '2-digit', minute: '2-digit'});
    const scrollDown = () => { log.scrollTop = log.scrollHeight; };

    function bubble(text, who) {
        welcome?.remove();
        const row = document.createElement('div');
        row.className = 'ai-row ' + who;
        const avatar = who === 'user' ? '' : '<div class="ai-avatar"><i class="bi bi-robot"></i></div>';
        row.innerHTML = avatar + '<div><div class="ai-bubble"></div><div class="ai-time">' + now() + '</div></div>';
        const b = row.querySelector('.ai-bubble');
        if (who === 'agent') b.innerHTML = md(text); else b.textContent = text;
        log.appendChild(row);
        scrollDown();
        return row;
    }

    function note(text) {
        const div = document.createElement('div');
        div.className = 'ai-note';
        div.innerHTML = '<span></span>';
        div.firstChild.textContent = text;
        log.appendChild(div);
        scrollDown();
    }

    function typing() {
        const row = document.createElement('div');
        row.className = 'ai-row agent ai-typing';
        row.innerHTML = '<div class="ai-avatar"><i class="bi bi-robot"></i></div><div class="ai-bubble"><i></i><i></i><i></i></div>';
        log.appendChild(row);
        scrollDown();
        return row;
    }

    function busy(on) {
        send.disabled = on;
        input.disabled = on || !pendingBox.classList.contains('d-none');
        pendingBox.querySelectorAll('button').forEach(b => b.disabled = on);
        if (!input.disabled && innerWidth >= 768) input.focus();
    }

    async function post(url, body) {
        busy(true);
        const wait = typing();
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
            scrollDown();
        }
    }

    function autosize() {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 144) + 'px';
        input.style.overflowY = input.scrollHeight > 144 ? "auto" : "hidden";
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        bubble(text, 'user');
        input.value = '';
        autosize();
        post(urls.message, {message: text});
    });

    input.addEventListener('input', autosize);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    welcome.querySelectorAll('.ai-chips button').forEach(function (chip) {
        chip.addEventListener('click', function () {
            input.value = chip.textContent;
            form.requestSubmit();
        });
    });

    pendingBox.querySelectorAll('button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const approve = btn.dataset.approve === '1';
            note(approve ? 'Confermato' : 'Annullato');
            pendingBox.classList.add('d-none');
            post(urls.confirm, {approve: approve});
        });
    });

    document.getElementById('ai-reset').addEventListener('click', async function () {
        await fetch(urls.reset, {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
        location.reload();
    });

    if (innerWidth >= 768) input.focus();
})();
</script>
@endsection
