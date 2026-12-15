/*
 * Voice appointment page, step 2:
 * when the voice (voice.js) finishes, the spoken text is sent to the server, which returns the
 * appointment fields (patient, phone, date, time, reason). They fill the editable preview.
 * Nothing is saved or sent here: the person checks the preview and presses "Create appointment".
 */
(function () {
    var box = document.getElementById('previewBox');
    if (!box) return;

    var transcript = document.getElementById('content');
    var statusEl   = document.getElementById('voiceStatus');
    var notes      = document.getElementById('parseNotes');
    var parseBtn   = document.getElementById('parseBtn');
    var manualBtn  = document.getElementById('showManual');
    var parseUrl   = box.getAttribute('data-parse-url');
    var csrf       = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var FIELDS     = ['customer_name', 'phone', 'appointment_date', 'appointment_time', 'doctor_name', 'details'];
    var RED        = ['border-red-400', 'ring-2', 'ring-red-200'];
    var busy       = false;

    function setStatus(msg, kind) {
        statusEl.textContent = msg;
        statusEl.className = 'mt-2 min-h-[1.25rem] text-sm ' +
            (kind === 'error' ? 'text-red-600' : kind === 'ok' ? 'text-emerald-600' : 'text-slate-500');
    }

    function show() { box.classList.remove('hidden'); }

    function mark(name, on) {
        var el = document.getElementById(name);
        if (!el) return;
        RED.forEach(function (c) { el.classList.toggle(c, on); });
    }

    // a red box turns normal as soon as the person types in it
    FIELDS.forEach(function (name) {
        var el = document.getElementById(name);
        if (el) el.addEventListener('input', function () { mark(name, false); });
    });

    function showNotes(lines) {
        notes.innerHTML = '';
        lines.forEach(function (l) {
            var p = document.createElement('p');
            p.textContent = l;
            notes.appendChild(p);
        });
        notes.classList.toggle('hidden', lines.length === 0);
    }

    async function parse(text) {
        if (busy) return;
        text = (text || '').trim();
        if (!text) return;

        busy = true;
        setStatus('Understanding your words...');
        parseBtn.classList.add('hidden');

        try {
            var res = await fetch(parseUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ text: text })
            });

            var data = {};
            try { data = await res.json(); } catch (e) {}

            if (!res.ok) {
                setStatus(data.error || data.message || ('Server error (' + res.status + ')'), 'error');
                show();   // the person can still type the details
                parseBtn.classList.remove('hidden');
                return;
            }

            FIELDS.forEach(function (name) {
                var el = document.getElementById(name);
                if (el) el.value = (data.fields && data.fields[name]) || '';
                mark(name, (data.missing || []).indexOf(name) !== -1);
            });

            var lines = (data.warnings || []).slice();
            if ((data.missing || []).length) {
                lines.unshift('Please fill the red boxes below.');
            }
            showNotes(lines);

            show();
            setStatus('Done' + (data.charged ? ' (Rs ' + Number(data.charged).toFixed(2) + ' charged)' : '') +
                '. Check the appointment below, change anything you want, then press "Create appointment".', 'ok');
            box.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (e) {
            setStatus('Network error. Check your connection and try again.', 'error');
            parseBtn.classList.remove('hidden');
        } finally {
            busy = false;
        }
    }

    // voice.js says: recording finished, here is the text
    document.addEventListener('voice:done', function (e) {
        var text = (e.detail && e.detail.text) || '';
        if (text.trim()) {
            parseBtn.classList.remove('hidden');
            parse(text);
        } else {
            setStatus('Nothing was heard. Please try again.', 'error');
        }
    });

    parseBtn.addEventListener('click', function () { parse(transcript.value); });

    manualBtn.addEventListener('click', function () {
        show();
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
})();
