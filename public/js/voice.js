(function () {
    var btn = document.getElementById('micBtn');
    if (!btn) return;

    var textarea = document.getElementById('content');
    var modeSel  = document.getElementById('mode');
    var statusEl = document.getElementById('voiceStatus');
    var icon     = document.getElementById('micIcon');
    var spin     = document.getElementById('micSpin');
    var csrf     = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var url      = btn.getAttribute('data-url');
    var romanUrl = btn.getAttribute('data-roman-url');

    var SR = window.SpeechRecognition || window.webkitSpeechRecognition;

    /* =====================================================
       0) MICROPHONE PERMISSION HELPER
       (a website cannot force-enable the mic, but it can guide the user)
       ===================================================== */

    var permBox   = document.getElementById('micPerm');
    var enableBtn = document.getElementById('enableMic');
    var perm = 'unknown';   // granted | prompt | denied | nodevice | insecure | unsupported | unknown

    function showPerm(name) {
        if (!permBox) return;
        var blocks = permBox.querySelectorAll('[data-perm]');
        for (var i = 0; i < blocks.length; i++) {
            blocks[i].classList.toggle('hidden', blocks[i].getAttribute('data-perm') !== name);
        }
        permBox.classList.toggle('hidden', name === 'none');
    }

    function setPerm(p) {
        perm = p;
        if (p === 'granted') showPerm('granted');
        else if (p === 'unknown') showPerm('prompt');
        else showPerm(p);
    }

    function applyPermState(s) {
        setPerm(s === 'granted' ? 'granted' : (s === 'denied' ? 'denied' : 'prompt'));
    }

    function initPerm() {
        if (!window.isSecureContext) { setPerm('insecure'); return; }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { setPerm('unsupported'); return; }

        if (navigator.permissions && navigator.permissions.query) {
            navigator.permissions.query({ name: 'microphone' }).then(function (st) {
                applyPermState(st.state);
                // updates by itself when the user changes it from the browser settings
                st.onchange = function () { applyPermState(st.state); };
            }).catch(function () { setPerm('unknown'); });
        } else {
            setPerm('unknown');
        }
    }

    // user closed the popup without choosing => still "prompt", not "blocked"
    function resolveDenied() {
        if (navigator.permissions && navigator.permissions.query) {
            return navigator.permissions.query({ name: 'microphone' }).then(function (st) {
                if (st.state === 'prompt') {
                    setPerm('prompt');
                    setStatus('The popup was closed. Press "Enable microphone" again and click Allow.', 'error');
                } else {
                    setPerm('denied');
                    setStatus('Microphone is blocked. Follow the steps shown below.', 'error');
                }
            }).catch(function () { setPerm('denied'); });
        }
        setPerm('denied');
        setStatus('Microphone is blocked. Follow the steps shown below.', 'error');
        return Promise.resolve();
    }

    // opens the browser's Allow popup; resolves true if the mic is usable
    function requestMic() {
        if (perm === 'insecure' || perm === 'unsupported') return Promise.resolve(false);

        return navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
            s.getTracks().forEach(function (t) { t.stop(); });   // we only wanted the permission
            setPerm('granted');
            return true;
        }).catch(function (e) {
            var name = e && e.name;
            if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setPerm('nodevice');
                setStatus('No microphone found.', 'error');
                return false;
            }
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
                return resolveDenied().then(function () { return false; });
            }
            setStatus('Could not open the microphone.', 'error');
            return false;
        });
    }

    function ensureMic() {
        return perm === 'granted' ? Promise.resolve(true) : requestMic();
    }

    function wirePermButtons() {
        if (enableBtn) {
            enableBtn.addEventListener('click', function () {
                setStatus('Waiting for you to click Allow in the browser popup...');
                requestMic().then(function (ok) {
                    if (ok) setStatus('Microphone is ready. Press the mic button and start speaking.', 'ok');
                });
            });
        }
        var reload = document.getElementById('permReload');
        if (reload) reload.addEventListener('click', function () { window.location.reload(); });

        var rechecks = document.querySelectorAll('[data-recheck]');
        for (var i = 0; i < rechecks.length; i++) {
            rechecks[i].addEventListener('click', function () {
                requestMic().then(function (ok) {
                    if (ok) setStatus('Microphone is ready. Press the mic button and start speaking.', 'ok');
                });
            });
        }
    }

    var state = 'idle';       // idle | recording | busy
    var usingLive = false;    // true = Web Speech API, false = record + Whisper

    /* ---------------- UI helpers ---------------- */

    function setStatus(msg, kind) {
        statusEl.textContent = msg;
        statusEl.className = 'mt-2 min-h-[1.25rem] text-sm ' +
            (kind === 'error' ? 'text-red-600' : kind === 'ok' ? 'text-emerald-600' : 'text-slate-500');
    }

    function setState(s) {
        state = s;
        btn.disabled = (s === 'busy');
        textarea.readOnly = (s !== 'idle');   // locked while recording or working
        if (modeSel) modeSel.disabled = (s !== 'idle');
        btn.classList.toggle('bg-indigo-600', s !== 'recording');
        btn.classList.toggle('hover:bg-indigo-700', s !== 'recording');
        btn.classList.toggle('bg-red-500', s === 'recording');
        btn.classList.toggle('mic-recording', s === 'recording');
        btn.classList.toggle('opacity-70', s === 'busy');
        icon.classList.toggle('hidden', s === 'busy');
        spin.classList.toggle('hidden', s !== 'busy');
    }

    function postForm(u, fd) {
        return fetch(u, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd
        });
    }

    /* =====================================================
       A) LIVE TYPING  (Web Speech API: English / Urdu / Roman Urdu)
       ===================================================== */

    var rec = null, wantRun = false, liveMode = 'en', liveError = false;
    var base = '', segs = [], interim = '', pending = 0;

    function joinText(parts) {
        return parts.filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
    }

    function render() {
        var spoken = joinText(segs.map(function (s) { return s.text; }).concat([interim]));
        textarea.value = base ? (spoken ? base + ' ' + spoken : base) : spoken;
        textarea.scrollTop = textarea.scrollHeight;
    }

    function romanize(text) {
        return fetch(romanUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ text: text })
        }).then(function (r) { return r.json(); })
          .then(function (d) { return d && d.text ? d.text : null; })
          .catch(function () { return null; });
    }

    function addFinal(text) {
        if (!text) return;

        if (liveMode === 'roman') {
            // show Urdu script first, then replace with Roman Urdu when ready
            var seg = { text: text };
            segs.push(seg);
            pending++;
            romanize(text).then(function (r) {
                if (r) seg.text = r;
            }).then(function () {
                pending--;
                render();
                if (!wantRun && pending === 0) liveDone();
            });
        } else {
            segs.push({ text: text });
        }
    }

    function startLive(mode) {
        liveMode = mode;
        liveError = false;
        wantRun = true;
        usingLive = true;
        base = '';
        textarea.value = '';
        segs = [];
        interim = '';
        pending = 0;

        rec = new SR();
        rec.lang = (mode === 'en') ? 'en-US' : 'ur-PK';
        rec.continuous = true;
        rec.interimResults = true;
        rec.maxAlternatives = 1;

        rec.onresult = function (e) {
            interim = '';
            for (var i = e.resultIndex; i < e.results.length; i++) {
                var r = e.results[i];
                var t = r[0].transcript.trim();
                if (r.isFinal) addFinal(t);
                else interim += (interim ? ' ' : '') + t;
            }
            render();
        };

        rec.onerror = function (e) {
            if (e.error === 'no-speech' || e.error === 'aborted') return;   // harmless
            liveError = true;
            wantRun = false;
            var msg = 'Voice error: ' + e.error;
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') {
                msg = 'Microphone is blocked. Follow the steps shown below.';
                setPerm('denied');
            } else if (e.error === 'network') {
                msg = 'Live voice needs an internet connection (Chrome/Edge).';
            } else if (e.error === 'language-not-supported') {
                msg = 'This browser does not support this language for live voice.';
            } else if (e.error === 'audio-capture') {
                msg = 'No microphone found.';
            }
            setStatus(msg, 'error');
        };

        rec.onend = function () {
            if (wantRun) {
                // browser stops after a silence, restart so it keeps listening
                try { rec.start(); } catch (err) {}
                return;
            }
            if (liveError) { setState('idle'); return; }
            if (pending > 0) {
                setState('busy');
                setStatus('Converting to Roman Urdu...');
                return;
            }
            liveDone();
        };

        try {
            rec.start();
        } catch (err) {
            setStatus('Could not start voice typing.', 'error');
            return;
        }

        setState('recording');
        setStatus(mode === 'roman'
            ? 'Listening... Urdu shows live and turns into Roman Urdu when you pause. Press the mic to stop.'
            : 'Listening... start speaking. Press the mic again to stop.');
    }

    function stopLive() {
        wantRun = false;
        setStatus('Finishing...');
        try { rec.stop(); } catch (err) {}
    }

    function voiceDone() {
        document.dispatchEvent(new CustomEvent('voice:done', { detail: { text: textarea.value.trim() } }));
    }

    function liveDone() {
        setState('idle');
        setStatus('Done.', 'ok');
        voiceDone();
    }

    /* =====================================================
       B) RECORD + WHISPER  ("Auto detect", text comes after stop)
       ===================================================== */

    var MAX_MS = 60000, MIN_BYTES = 2000;
    var recorder = null, chunks = [], stream = null, timer = null;

    function pickMime() {
        if (!window.MediaRecorder) return '';
        var list = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'];
        for (var i = 0; i < list.length; i++) {
            if (MediaRecorder.isTypeSupported(list[i])) return list[i];
        }
        return '';
    }

    function releaseMic() {
        if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
        }
    }

    async function startRecord() {
        usingLive = false;

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
            setStatus('Mic is not available. Use Chrome or Edge on localhost or HTTPS.', 'error');
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch (e) {
            var denied = e && (e.name === 'NotAllowedError' || e.name === 'SecurityError');
            if (denied) setPerm('denied');
            setStatus(denied ? 'Microphone is blocked. Follow the steps shown below.'
                             : 'Could not open the microphone.', 'error');
            return;
        }

        chunks = [];
        var mime = pickMime();
        recorder = mime ? new MediaRecorder(stream, { mimeType: mime }) : new MediaRecorder(stream);

        recorder.ondataavailable = function (ev) {
            if (ev.data && ev.data.size > 0) chunks.push(ev.data);
        };

        recorder.onstop = function () {
            clearTimeout(timer);
            releaseMic();
            sendAudio(new Blob(chunks, { type: recorder.mimeType || 'audio/webm' }));
        };

        recorder.start();
        setState('recording');
        setStatus('Recording... press the mic again to stop. Text appears after you stop.');
        timer = setTimeout(stopRecord, MAX_MS);
    }

    function stopRecord() {
        if (recorder && recorder.state !== 'inactive') recorder.stop();
    }

    async function sendAudio(blob) {
        if (blob.size < MIN_BYTES) {
            setState('idle');
            setStatus('Recording was too short. Please try again.', 'error');
            return;
        }

        setState('busy');
        setStatus('Transcribing...');

        var fd = new FormData();
        var ext = blob.type.indexOf('mp4') !== -1 ? 'mp4' : (blob.type.indexOf('ogg') !== -1 ? 'ogg' : 'webm');
        fd.append('audio', blob, 'audio.' + ext);
        fd.append('mode', 'auto');

        try {
            var res = await postForm(url, fd);
            var data = {};
            try { data = await res.json(); } catch (e) {}

            if (!res.ok) {
                setStatus(data.error || data.message || ('Server error (' + res.status + ')'), 'error');
            } else {
                textarea.value = data.text;
                setStatus('Done.', 'ok');
                setState('idle');
                voiceDone();
            }
        } catch (e) {
            setStatus('Network error. Check your connection and try again.', 'error');
        } finally {
            setState('idle');
        }
    }

    /* ---------------- button ---------------- */

    function begin(mode) {
        if (mode === 'auto') {
            startRecord();
        } else if (SR) {
            startLive(mode);
        } else {
            setStatus('Live typing needs Chrome or Edge. Or choose "Auto detect".', 'error');
        }
    }

    btn.addEventListener('click', function () {
        if (state === 'recording') {
            if (usingLive) stopLive(); else stopRecord();
            return;
        }
        if (state !== 'idle') return;

        var mode = modeSel ? modeSel.value : 'en';

        ensureMic().then(function (ok) {
            if (!ok) {
                if (permBox && !permBox.classList.contains('hidden')) {
                    permBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return;
            }
            begin(mode);
        });
    });

    wirePermButtons();
    initPerm();

    window.addEventListener('beforeunload', function () {
        wantRun = false;
        try { if (rec) rec.abort(); } catch (e) {}
        releaseMic();
    });
})();
