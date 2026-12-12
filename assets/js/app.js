/* ==========================================================
   Before I Forget — interactions
   ========================================================== */
(function () {
    'use strict';

    const $  = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    /* ---------- Dark mode ---------- */
    $$('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const root = document.documentElement;
            const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('bif-theme', next); } catch (e) {}
        });
    });

    /* ---------- Flash messages ---------- */
    $$('[data-flash]').forEach((el) => {
        const close = () => {
            el.classList.add('is-leaving');
            setTimeout(() => el.remove(), 320);
        };
        $('[data-flash-close]', el)?.addEventListener('click', close);
        setTimeout(close, 5000);
    });

    /* ---------- Confirm before dangerous actions ---------- */
    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    /* ---------- Reveal on scroll ---------- */
    const revealEls = $$('.reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

        revealEls.forEach((el, i) => {
            el.style.setProperty('--d', (i % 6) * 70 + 'ms');
            io.observe(el);
        });
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    /* ---------- Count-up numbers on the dashboard ---------- */
    $$('[data-count-up]').forEach((el) => {
        const target = parseInt(el.dataset.countUp, 10) || 0;
        if (target === 0) return;
        const start = performance.now();
        const duration = 1100;
        const step = (now) => {
            const p = Math.min(1, (now - start) / duration);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(step);
        };
        el.textContent = '0';
        requestAnimationFrame(step);
    });

    /* ---------- Time capsule countdown ---------- */
    $$('[data-unlock]').forEach((el) => {
        const target = new Date(el.dataset.unlock + 'T00:00:00');
        const tick = () => {
            let s = Math.max(0, Math.floor((target - new Date()) / 1000));
            if (s === 0) { location.reload(); return; }
            const d = Math.floor(s / 86400); s %= 86400;
            const h = Math.floor(s / 3600);  s %= 3600;
            const m = Math.floor(s / 60);    s %= 60;
            el.innerHTML =
                `<span><b>${d}</b>days</span><span><b>${h}</b>hours</span>` +
                `<span><b>${m}</b>min</span><span><b>${s}</b>sec</span>`;
        };
        tick();
        setInterval(tick, 1000);
    });

    /* ---------- Keyboard shortcuts:  N = new memory,  / = search ---------- */
    document.addEventListener('keydown', (e) => {
        if (e.target.closest('input, textarea, select, [contenteditable]')) return;
        if (e.metaKey || e.ctrlKey || e.altKey) return;

        if (e.key === '/') {
            const search = $('[data-search]');
            if (search) { e.preventDefault(); search.focus(); }
        }
        if (e.key === 'n' || e.key === 'N') {
            const link = $('[data-shortcut-new]');
            if (link) location.href = link.href;
        }
    });

    /* ---------- Show / hide password ---------- */
    $$('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.setAttribute('aria-label', input.type === 'password' ? 'Show password' : 'Hide password');
        });
    });

    /* ---------- Password strength meter ---------- */
    $$('[data-strength]').forEach((input) => {
        const meter = $(input.dataset.strength);
        if (!meter) return;
        const label = $('span', meter);
        const names = ['', 'Weak', 'Okay', 'Good', 'Strong'];
        input.addEventListener('input', () => {
            const v = input.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) score++;
            if (!v) score = 0;
            meter.dataset.level = score;
            label.textContent = names[score];
        });
    });

    /* ---------- File previews + drag highlight ---------- */
    $$('input[type="file"][data-preview]').forEach((input) => {
        const slot = input.closest('.media-panel')?.querySelector('[data-preview-slot]');
        const zone = input.closest('.dropzone');

        if (zone) {
            ['dragenter', 'dragover'].forEach((ev) => input.addEventListener(ev, () => zone.classList.add('is-drag')));
            ['dragleave', 'drop'].forEach((ev) => input.addEventListener(ev, () => zone.classList.remove('is-drag')));
        }
        if (!slot) return;

        input.addEventListener('change', () => {
            slot.innerHTML = '';
            const file = input.files[0];
            if (!file) return;

            const type = input.dataset.preview;
            const media = document.createElement(type === 'image' ? 'img' : type);
            media.src = URL.createObjectURL(file);
            if (type !== 'image') media.controls = true;

            const info = document.createElement('small');
            info.textContent = file.name + ' · ' + (file.size / 1048576).toFixed(1) + ' MB';

            slot.append(media, info);
        });
    });

    /* ---------- Character counter ---------- */
    $$('[data-count]').forEach((field) => {
        const out = $(field.dataset.count);
        if (!out) return;
        const update = () => {
            const words = field.value.trim() ? field.value.trim().split(/\s+/).length : 0;
            out.textContent = `${words} words · ${field.value.length} / ${field.maxLength} characters`;
        };
        field.addEventListener('input', update);
        update();
    });

    /* ---------- "Inspire me" writing prompts ---------- */
    const inspireBtn = $('[data-inspire]');
    if (inspireBtn) {
        const prompts = [
            'What made you smile today, even for a second?',
            'Describe a place that feels like home. What does it smell like?',
            'Who made this moment special, and what would you tell them?',
            'What did you learn about yourself that day?',
            'Write about a small thing you never want to forget.',
            'What were you wearing, eating, listening to?',
            'If this moment had a soundtrack, what song would it be?',
            'What would your 10-year-old self think of this memory?',
            'Describe the light, the weather, the sounds around you.',
            'What were you worried about then — and how did it turn out?',
        ];
        const textarea = $(inspireBtn.dataset.inspire);
        let i = Math.floor(Math.random() * prompts.length);
        inspireBtn.addEventListener('click', () => {
            i = (i + 1) % prompts.length;
            textarea.placeholder = prompts[i];
            textarea.focus();
            inspireBtn.classList.remove('pop');
            void inspireBtn.offsetWidth;
            inspireBtn.classList.add('pop');
        });
    }

    /* ---------- Time capsule switch ---------- */
    const capsuleToggle = $('#capsuleToggle');
    if (capsuleToggle) {
        const box = $('#capsuleDate');
        const input = $('input', box);
        const sync = () => {
            box.hidden = !capsuleToggle.checked;
            input.required = capsuleToggle.checked;
            if (!capsuleToggle.checked) input.value = '';
        };
        capsuleToggle.addEventListener('change', sync);
        sync();
    }

    /* ---------- Voice recorder ---------- */
    const recordBtn = $('#recordButton');
    let mediaRecorder = null;

    if (recordBtn) {
        const stopBtn     = $('#stopButton');
        const status      = $('#recordStatus');
        const timer       = $('#recordTimer');
        const preview     = $('#recordedAudioPreview');
        const hiddenInput = $('#audioRecordInput');
        const discardBtn  = $('#discardRecording');
        const wrapper     = $('[data-recorder]');
        let chunks = [];
        let stream = null;
        let timerId = null;

        const formatTime = (sec) =>
            String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');

        recordBtn.addEventListener('click', async () => {
            if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                alert('Audio recording is not supported in this browser.');
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ audio: true });

                const options = {};
                if (MediaRecorder.isTypeSupported('audio/webm')) options.mimeType = 'audio/webm';
                else if (MediaRecorder.isTypeSupported('audio/mp4')) options.mimeType = 'audio/mp4';
                else if (MediaRecorder.isTypeSupported('audio/ogg')) options.mimeType = 'audio/ogg';

                mediaRecorder = new MediaRecorder(stream, options);
                chunks = [];

                mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) chunks.push(e.data); };

                mediaRecorder.onstop = () => {
                    const blob = new Blob(chunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                    const ext = blob.type.includes('ogg') ? 'ogg' : blob.type.includes('mp4') ? 'm4a' : 'webm';
                    const file = new File([blob], 'memory-recording.' + ext, { type: blob.type });

                    const dt = new DataTransfer();
                    dt.items.add(file);
                    hiddenInput.files = dt.files;

                    preview.src = URL.createObjectURL(blob);
                    preview.hidden = false;
                    discardBtn.hidden = false;
                    status.textContent = 'Recording ready! Listen to it before saving.';
                    stream.getTracks().forEach((t) => t.stop());
                };

                mediaRecorder.start();
                const started = Date.now();
                timer.textContent = '00:00';
                timerId = setInterval(() => {
                    timer.textContent = formatTime(Math.floor((Date.now() - started) / 1000));
                }, 500);

                wrapper.classList.add('is-recording');
                recordBtn.disabled = true;
                stopBtn.disabled = false;
                status.textContent = 'Recording… speak from the heart.';
            } catch (err) {
                status.textContent = 'Microphone permission was not granted.';
            }
        });

        stopBtn.addEventListener('click', () => {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
                clearInterval(timerId);
                wrapper.classList.remove('is-recording');
                recordBtn.disabled = false;
                stopBtn.disabled = true;
            }
        });

        discardBtn.addEventListener('click', () => {
            hiddenInput.value = '';
            preview.hidden = true;
            preview.removeAttribute('src');
            discardBtn.hidden = true;
            timer.textContent = '00:00';
            status.textContent = 'Recording discarded.';
        });
    }

    /* ---------- Memory form checks + loading state ---------- */
    const memoryForm = $('#memoryForm');
    if (memoryForm) {
        memoryForm.addEventListener('submit', (e) => {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                e.preventDefault();
                alert('Please stop the recording before saving.');
                return;
            }
            const upload = $('#audioUpload');
            const record = $('#audioRecordInput');
            if (upload?.files.length && record?.files.length) {
                e.preventDefault();
                alert('Please choose either an audio upload or a voice recording, not both.');
                return;
            }
            if (!memoryForm.checkValidity()) {
                e.preventDefault();
                memoryForm.reportValidity();
                return;
            }
            $('#saveButton')?.classList.add('is-loading');
        });
    }
})();
