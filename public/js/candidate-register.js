 (() => {
            const DEMO = false;                 // true = show success screen without a backend
            const ENDPOINT = document.getElementById('reg').dataset.action;
            const CSRF = document.querySelector('meta[name="csrf-token"]').content;
            const FIELDS = [
                ['name', 'email', 'phone', 'password', 'password_confirmation'],
                ['agree']
            ];

            const form = document.getElementById('reg');
            const card = document.getElementById('card');
            const panels = [...form.querySelectorAll('.panel-step')];
            const stepEls = [...document.querySelectorAll('.stepper .step')];
            const bars = [...document.querySelectorAll('.stepper .bar')];
            const backBtn = document.getElementById('back');
            const nextBtn = document.getElementById('next');
            const submitBtn = document.getElementById('submit');
            const banner = document.getElementById('banner');
            let cur = 0;

            const el = n => form.elements[n];

            const RULES = {
                name: v => v.trim().length < 2 ? 'Please enter your full name.' : '',
                email: v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? '' : 'Enter a valid email address.',
                phone: v => /^\+880\s?[0-9]{10}$/.test(v.trim()) ? '' : 'Invalid phone number. Use +880 followed by your mobile number.',
                password: v => v.length < 8 ? 'Use at least 8 characters.' : (!/[A-Za-z]/.test(v) || !/\d/.test(v)) ? 'Include at least one letter and one number.' : '',
                password_confirmation: v => !v ? 'Please confirm your password.' : v !== el('password').value ? 'Passwords do not match.' : '',
                agree: c => c ? '' : 'You need to accept the terms to continue.'
            };

            function setError(name, msg) {
                const f = el(name);
                const box = f.closest('.f');
                box.classList.toggle('err', !!msg);
                box.querySelector('.msg-err').textContent = msg || '';
                f.setAttribute('aria-invalid', msg ? 'true' : 'false');
            }
            function check(name) {
                const f = el(name);
                const msg = RULES[name](f.type === 'checkbox' ? f.checked : f.value);
                setError(name, msg);
                return !msg;
            }
            function validateStep(i) {
                let first = null;
                FIELDS[i].forEach(n => { if (!check(n) && !first) first = n; });
                if (first) el(first).focus();
                return !first;
            }

            // live validation
            Object.keys(RULES).forEach(n => {
                const f = el(n);
                const evt = (f.type === 'checkbox' || f.tagName === 'SELECT') ? 'change' : 'input';
                f.addEventListener('blur', () => { if (f.type !== 'checkbox' && f.value !== '') check(n); });
                f.addEventListener(evt, () => { if (f.closest('.f').classList.contains('err')) check(n); });
            });

            // Phone prefix: +880 shown as placeholder, auto-prefixed on input
            const phoneInput = el('phone');
            const PHONE_PREFIX = '+880 ';
            if (phoneInput) {
                phoneInput.addEventListener('input', () => {
                    let v = phoneInput.value;
                    if (!v.startsWith(PHONE_PREFIX)) {
                        v = PHONE_PREFIX + v.replace(PHONE_PREFIX, '');
                    }
                    phoneInput.value = v;
                    if (phoneInput.selectionStart < PHONE_PREFIX.length) {
                        phoneInput.setSelectionRange(PHONE_PREFIX.length, PHONE_PREFIX.length);
                    }
                });
                phoneInput.addEventListener('focus', () => {
                    if (!phoneInput.value.startsWith(PHONE_PREFIX)) {
                        phoneInput.value = PHONE_PREFIX + phoneInput.value;
                    }
                    if (phoneInput.selectionStart < PHONE_PREFIX.length) {
                        phoneInput.setSelectionRange(PHONE_PREFIX.length, PHONE_PREFIX.length);
                    }
                });
                phoneInput.addEventListener('keydown', (e) => {
                    const start = phoneInput.selectionStart;
                    const end = phoneInput.selectionEnd;
                    if (e.key === 'Backspace' && start <= PHONE_PREFIX.length && start === end) {
                        e.preventDefault();
                    }
                    if (e.key === 'Delete' && start === 0 && end === 0 && phoneInput.value.length <= PHONE_PREFIX.length) {
                        e.preventDefault();
                    }
                });
            }

            // password strength
            const meter = document.getElementById('meter');
            const meterText = document.getElementById('meterText');
            el('password').addEventListener('input', e => {
                const v = e.target.value;
                let s = 0;
                if (v.length >= 8) s++;
                if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
                if (/\d/.test(v)) s++;
                if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
                if (v) s = Math.max(1, s);
                meter.dataset.s = s;
                meterText.textContent = v ? ['', 'Weak', 'Fair', 'Good', 'Strong'][s] : 'Use letters, numbers and a symbol.';
                if (el('password_confirmation').value) check('password_confirmation');
            });

            // show / hide password
            document.querySelectorAll('.eye').forEach(b => b.addEventListener('click', () => {
                const i = el(b.dataset.for);
                const show = i.type === 'password';
                i.type = show ? 'text' : 'password';
                b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                b.querySelector('use').setAttribute('href', show ? '#i-eye-off' : '#i-eye');
            }));

            // live profile preview
            const vAvatar = document.getElementById('vAvatar'), vName = document.getElementById('vName'),
                vSub = document.getElementById('vSub'), vSite = document.getElementById('vSite');
            function updateCard() {
                const name = el('name').value.trim() || 'Your Name';
                vAvatar.textContent = name.charAt(0).toUpperCase();
                vName.textContent = name;
                vSite.textContent = el('email').value.trim() || 'you@email.com';
            }
            ['name', 'email'].forEach(n => {
                el(n).addEventListener('input', updateCard);
                el(n).addEventListener('change', updateCard);
            });

            // steps
            function go(i) {
                cur = i;
                panels.forEach((p, j) => p.classList.toggle('show', j === i));
                stepEls.forEach((s, j) => {
                    s.classList.toggle('active', j === i);
                    s.classList.toggle('done', j < i);
                    s.querySelector('b').innerHTML = j < i ? '<svg class="ic"><use href="#i-check"/></svg>' : String(j + 1);
                });
                bars.forEach((b, j) => b.classList.toggle('full', j < i));
                backBtn.hidden = i === 0;
                nextBtn.hidden = i === panels.length - 1;
                submitBtn.hidden = i !== panels.length - 1;
                banner.hidden = true;
                if (i === panels.length - 1) fillReview();
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            function fillReview() {
                const rows = [['Name', 'name'], ['Email', 'email'], ['Phone', 'phone']];
                const dl = document.getElementById('review');
                dl.replaceChildren();
                rows.forEach(([label, n]) => {
                    const d = document.createElement('div');
                    const dt = document.createElement('dt'); dt.textContent = label;
                    const dd = document.createElement('dd');
                    dd.textContent = el(n).value.trim() || '—';
                    d.append(dt, dd);
                    dl.append(d);
                });
            }

            nextBtn.addEventListener('click', () => { if (validateStep(cur)) go(cur + 1); });
            backBtn.addEventListener('click', () => go(cur - 1));

            function showDone(demo) {
                document.getElementById('formView').hidden = true;
                document.getElementById('doneView').hidden = false;
                
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            function showBanner(msg) { banner.textContent = msg; banner.hidden = false; }

            form.addEventListener('submit', async e => {
                e.preventDefault();
                const reviewStep = panels.length - 1;
                if (cur < reviewStep) { nextBtn.click(); return; }
                if (!validateStep(reviewStep)) return;

                const body = { agree: true, password: el('password').value, password_confirmation: el('password_confirmation').value };
                ['name', 'email', 'phone']
                    .forEach(n => { body[n] = el(n).value.trim(); });
                body.phone = body.phone.trim();

                const label = submitBtn.textContent;
                submitBtn.disabled = true;
                submitBtn.textContent = 'Creating account…';
                banner.hidden = true;
                try {
                    if (DEMO) { await new Promise(r => setTimeout(r, 600)); showDone(true); return; }

                    const res = await fetch(ENDPOINT, {
                        method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },                        body: JSON.stringify(body)
                    });
                    const data = await res.json().catch(() => ({}));

                    if (res.status === 422) {                       // Laravel validation errors
                        const errs = data.errors || {};
                        const names = Object.keys(errs).filter(n => el(n));
                        names.forEach(n => setError(n, errs[n][0]));
                        if (names.length) {
                            const step = FIELDS.findIndex(list => names.some(n => list.includes(n)));
                            go(step);
                            el(names.find(n => FIELDS[step].includes(n))).focus();
                        } else {
                            showBanner(data.message || 'Please check your details and try again.');
                        }
                        return;
                    }
                    if (!res.ok) throw new Error(data.message || 'Something went wrong (' + res.status + '). Please try again.');
                    showDone(false);
                } catch (err) {
                    showBanner(err.message || 'Could not reach the server. Please try again.');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = label;
                }
            });
        })();