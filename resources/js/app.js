import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';

window.Alpine = Alpine;
Alpine.plugin(focus);

/* ------------------------------------------------------------------
 | reCAPTCHA v2 (checkbox), explicit rendering, loaded lazily so the
 | Google script only downloads when somebody actually uses a form.
 | Several widgets per page are supported (hero, modal, inline forms).
 * ------------------------------------------------------------------ */
let recaptchaLoading = null;
function loadRecaptcha() {
    if (!recaptchaLoading) {
        recaptchaLoading = new Promise((resolve, reject) => {
            window.__ggtRecaptchaReady = resolve;
            const s = document.createElement('script');
            s.src = 'https://www.google.com/recaptcha/api.js?render=explicit&onload=__ggtRecaptchaReady';
            s.async = true;
            s.defer = true;
            s.onerror = () => { recaptchaLoading = null; reject(new Error('reCAPTCHA failed to load')); };
            document.head.appendChild(s);
        });
    }
    return recaptchaLoading;
}

const captcha = {
    async render(el) {
        if (!el || el.dataset.widgetId || !el.dataset.sitekey) return;
        el.dataset.widgetId = 'pending';
        try {
            await loadRecaptcha();
            window.grecaptcha.ready(() => {
                el.dataset.widgetId = String(window.grecaptcha.render(el, {
                    sitekey: el.dataset.sitekey,
                    // The normal widget is 304px wide: use compact when the container is narrower.
                    size: (el.clientWidth || window.innerWidth) < 310 ? 'compact' : 'normal',
                }));
            });
        } catch {
            delete el.dataset.widgetId;
        }
    },
    reset(el) {
        const id = el && el.dataset.widgetId;
        if (id && id !== 'pending' && window.grecaptcha) window.grecaptcha.reset(Number(id));
    },
};

/* ------------------------------------------------------------------
 | Enquiry modal (one shared form; other buttons pre-configure it)
 * ------------------------------------------------------------------ */
Alpine.store('modal', {
    open: false,
    form: 'header_modal',
    packageId: '',
    title: '',
    subtitle: '',
    prefill: '',
    opener: null,
    defaults() {
        const el = document.getElementById('enquiry-modal');
        return { title: el?.dataset.title || 'Get your free quote', subtitle: el?.dataset.subtitle || '' };
    },
    show(opts = {}) {
        const d = this.defaults();
        this.form = opts.form || 'header_modal';
        this.packageId = opts.packageId || '';
        this.title = opts.title || d.title;
        this.subtitle = opts.subtitle ?? d.subtitle;
        this.prefill = opts.prefill || '';
        this.opener = document.activeElement;
        this.open = true;
    },
    hide() {
        this.open = false;
        this.opener?.focus?.();
    },
});

/* ------------------------------------------------------------------
 | Enquiry form behaviour: AJAX submit with inline errors, then redirect.
 | Without JavaScript the form posts normally and the server redirects.
 * ------------------------------------------------------------------ */
Alpine.data('enquiryForm', (opts = {}) => ({
    errors: {},
    sending: false,
    success: false,
    generalError: '',

    init() {
        this.initPhone();
        // $refs only exist once Alpine has built the form's children, so look the captcha box up after that.
        this.$nextTick(() => {
            const el = this.$refs.captcha;
            if (!el) return;
            const render = () => captcha.render(el);
            if (opts.eager) {
                render();
            } else {
                // Only load Google's script once the visitor starts using the form (keeps pages fast and cookie-free until then).
                ['focusin', 'pointerdown', 'touchstart'].forEach((ev) => this.$el.addEventListener(ev, render, { once: true, passive: true }));
            }
        });
    },

    /** Phone: the chosen country's dial code is written into the phone box, and the length is checked per country (same table as the server, Countries::LENGTHS). */
    initPhone() {
        const form = this.$el, sel = form.querySelector('[name="phone_country"]'), input = form.querySelector('[name="phone"]');
        let table = {};
        try { table = JSON.parse(form.dataset.phones || '{}'); } catch { return; }
        if (!sel || !input) return;
        const dial = () => (table[sel.value] || [])[0] || '';
        const numbers = (text) => text.replace(/\D/g, '');
        let shownDial = '';   // the code currently written in the box
        let lastGood = '';
        // The part after the dial code in the box.
        const national = () => numbers(input.value.startsWith(shownDial) ? input.value.slice(shownDial.length) : input.value);
        const write = (digits) => {
            shownDial = dial();
            input.value = `${shownDial} ${digits}`;
            lastGood = input.value;
        };
        // Digits only after the dial code, no longer than the country allows. type = the input event's inputType.
        const clean = (type = '') => {
            const raw = input.value;
            const fromEnd = raw.length - (input.selectionStart ?? raw.length);
            let rest = raw.startsWith(shownDial) ? raw.slice(shownDial.length) : raw;
            // backspacing into the dial code puts it back
            if (type.startsWith('delete') && !raw.startsWith(shownDial)) rest = `${shownDial} `.startsWith(raw) ? '' : lastGood.slice(shownDial.length);
            rest = rest.trim();
            // a pasted or autofilled international number ("+353 87...", "00353 87..."): pick its country, drop its code
            const international = rest.includes('+') ? numbers(rest.slice(rest.indexOf('+'))) : (rest.startsWith('00') && rest.length > 6 ? numbers(rest).slice(2) : '');
            if (international) {
                const code = (iso) => numbers(table[iso][0]);
                if (!international.startsWith(code(sel.value))) {
                    const match = Object.keys(table).filter((iso) => international.startsWith(code(iso))).sort((a, b) => code(b).length - code(a).length)[0];
                    if (match) sel.value = match;
                }
                rest = international.startsWith(code(sel.value)) ? international.slice(code(sel.value).length) : international;
            }
            let digits = numbers(rest);
            if (numbers(dial()) === '1') digits = digits.replace(/^1/, '');   // US / Canada numbers never start with 1
            const max = (table[sel.value] || [])[2] || 14;
            const limit = max + (sel.value !== 'IT' && digits.startsWith('0') ? 1 : 0);   // a leading trunk 0 is not counted
            // typing stops at the limit; a longer pasted number is left in place and reported, never silently cut
            if (digits.length > limit && type === 'insertText' && national().length >= limit) digits = numbers(lastGood.slice(shownDial.length));
            write(digits);
            if (document.activeElement === input) {
                const at = Math.max(shownDial.length + 1, input.value.length - fromEnd);
                input.setSelectionRange(at, at);
            }
            return digits.length > limit;
        };
        const onlyDial = () => !national();
        // Every form starts with the default country's dial code in the box (compact forms included).
        shownDial = dial();
        if (input.value.trim()) clean(); else write('');
        input.setAttribute('inputmode', 'tel');
        sel.addEventListener('change', () => {
            write(national());
            if (this.errors.phone || !onlyDial()) this.checkPhone();
        });
        // Re-picking the country that is already selected fires no "change", so also fill an emptied box when the select is used.
        ['focus', 'click'].forEach((ev) => sel.addEventListener(ev, () => { if (!input.value.trim()) write(''); }));
        input.addEventListener('focus', () => { if (!input.value.trim()) write(''); });
        input.addEventListener('blur', () => { if (!onlyDial()) this.checkPhone(); });
        input.addEventListener('input', (e) => { const tooLong = clean(e.inputType || ''); if (tooLong || this.errors.phone) this.checkPhone(); });
        this.checkPhone = () => {
            const [, min, max] = table[sel.value] || ['', 4, 14];
            const digits = sel.value === 'IT' ? national() : national().replace(/^0+/, '');
            let msg = '';
            if (!digits.length) msg = 'Please enter your phone number.';
            else if (digits.length < min || digits.length > max) msg = 'Please use a correct phone number.';
            const { phone, ...others } = this.errors;
            this.errors = msg ? { ...others, phone: [msg] } : others;
            return !msg;
        };
    },
    checkPhone() { return true; },

    async submit(event) {
        const form = event.target;
        this.generalError = '';
        if (!form.reportValidity()) return;
        if (!this.checkPhone()) { form.querySelector('[name="phone"]')?.focus(); return; }
        this.sending = true;
        this.errors = {};
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (res.status === 422) {
                this.errors = (await res.json()).errors || {};
                captcha.reset(this.$refs.captcha);
                this.$nextTick(() => form.querySelector('[aria-invalid="true"], .field-error')?.scrollIntoView({ block: 'center', behavior: 'smooth' }));
            } else if (res.status === 429) {
                this.generalError = 'Too many attempts. Please wait a minute and try again.';
            } else if (res.ok) {
                const data = await res.json();
                this.success = true;
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push({ event: 'enquiry_submitted', form_name: opts.formName || form.elements.form_name?.value });
                setTimeout(() => { window.location.href = data.redirect; }, 700);
            } else {
                this.generalError = 'Sorry, something went wrong. Please try again or contact us directly.';
                captcha.reset(this.$refs.captcha);
            }
        } catch {
            this.generalError = 'Network problem. Please check your connection and try again.';
        } finally {
            this.sending = false;
        }
    },
}));

/* ------------------------------------------------------------------
 | Looping slide carousel (home "Travel in Style" destinations), as the
 | source's Elementor carousel: 3 / 2 / 1 per view (lg / md / phone, CSS
 | var --pv), infinite loop, autoplay every 3s with a 0.5s slide, pauses on
 | hover / focus and stops after the visitor uses it; arrows, dots, swipe.
 | The view renders the n slides three times (copies 1 and 3 are inert
 | clones); the track sits on copy 2 and jumps back by n, without
 | animation, whenever it moves into copy 1 or 3.
 * ------------------------------------------------------------------ */
Alpine.data('loopCarousel', (n, delay = 3000) => ({
    n, i: n, animate: true, hold: false, stopped: false, timer: null, x0: null,
    init() {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) this.stopped = true;
        this.timer = setInterval(() => { if (!this.hold && !this.stopped && !document.hidden) this.go(this.i + 1); }, delay);
    },
    destroy() { clearInterval(this.timer); },
    get current() { return ((this.i - this.n) % this.n + this.n) % this.n; },
    go(to) { this.animate = true; this.i = to; },
    user(to) { this.stopped = true; this.go(to); },
    settle() {
        if (this.i >= 2 * this.n || this.i < this.n) {
            this.animate = false;
            this.i = this.n + this.current;
            requestAnimationFrame(() => requestAnimationFrame(() => { this.animate = true; }));
        }
    },
    down(e) { this.x0 = e.clientX; },
    up(e) { if (this.x0 === null) return; const dx = e.clientX - this.x0; this.x0 = null; if (Math.abs(dx) > 40) this.user(this.i + (dx < 0 ? 1 : -1)); },
}));

/* ------------------------------------------------------------------
 | Hero quiz: data-driven steps (from the database), answers kept in
 | Alpine state and submitted with the contact form in ONE request.
 * ------------------------------------------------------------------ */
Alpine.data('heroQuiz', (steps) => ({
    // Steps can be conditional (showIf: [step key, answer]), as on goeurogolf.com: Ireland -> area of Ireland (Yes -> which
    // area), UK -> which country. The visitor's path = the steps shown for their answers; only those answers are sent.
    steps,
    i: 0,             // index into steps; steps.length = the contact form
    answers: {},
    ready: false,     // true once Alpine has taken over from the server-rendered first question
    touched: false,   // true after the first click, so only later steps animate in
    holdH: 0,         // height of the server-rendered first question, kept for the interactive one so the card does not jump
    init() { this.holdH = this.$refs.ssr ? Math.ceil(this.$refs.ssr.getBoundingClientRect().height) : 0; this.ready = true; },
    shown(idx) {
        const s = this.steps[idx];
        if (!s || !s.showIf) return !!s;
        const [key, value] = s.showIf;
        const parent = this.steps.findIndex((x) => x.key === key);
        return this.answers[key] === value && (parent < 0 || this.shown(parent));
    },
    get path() { return this.steps.map((s, idx) => idx).filter((idx) => this.shown(idx)); },
    get total() { return this.path.length; },
    get pos() { const p = this.path.indexOf(this.i); return p < 0 ? this.total : p; },
    get onForm() { return this.i >= this.steps.length; },
    get step() { return this.steps[this.i] || null; },
    get pct() { return Math.round((this.pos / (this.total + 1)) * 100); },
    get sent() {
        const out = {};
        for (const idx of this.path) { const k = this.steps[idx].key; if (this.answers[k]) out[k] = this.answers[k]; }
        return out;
    },
    pick(label) {
        this.answers[this.step.key] = label;
        setTimeout(() => this.advance(), 180);
    },
    advance() {
        this.touched = true;
        let n = this.i + 1;
        while (n < this.steps.length && !this.shown(n)) n++;
        this.i = Math.min(n, this.steps.length);
        this.$nextTick(() => this.$refs.card?.querySelector('[data-autofocus]')?.focus({ preventScroll: true }));
    },
    next() { if (this.answers[this.step.key]) this.advance(); },
    back() {
        this.touched = true;
        let n = this.i - 1;
        while (n > 0 && !this.shown(n)) n--;
        if (n >= 0) this.i = n;
    },
    summary() { return Object.values(this.sent).join(' · '); },
}));

/* ------------------------------------------------------------------
 | Mobile carousels: any [data-carousel] row gets prev/next arrows and
 | dots under it so people can tell it swipes. data-carousel="sm|md|lg" = the
 | breakpoint where the row stops being a carousel ("all" = never); data-carousel-light
 | for dark backgrounds. Add .geg-peek (app.css) for a phone row with a right offset.
 * ------------------------------------------------------------------ */
function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((track) => {
        const items = [...track.children];
        if (items.length < 2) return;
        const bp = track.dataset.carousel || 'md';
        const light = track.hasAttribute('data-carousel-light');
        const hide = bp === 'all' ? '' : bp === 'sm' ? 'sm:hidden' : bp === 'lg' ? 'lg:hidden' : 'md:hidden';
        const arrow = (dir) => `<button type="button" data-dir="${dir}" aria-label="${dir < 0 ? 'Previous' : 'Next'}" class="grid size-10 place-items-center rounded-full border-2 transition ${light ? 'border-white text-white hover:bg-white hover:text-brand-navy' : 'border-brand-navy text-brand-navy hover:bg-brand-navy hover:text-white'}"><svg viewBox="0 0 24 24" class="size-4 ${dir < 0 ? 'rotate-180' : ''}" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>`;
        const nav = document.createElement('div');
        nav.className = `mt-4 flex items-center justify-center gap-4 ${hide}`;
        track.after(nav);
        // One "position" per card step; when several cards are visible (desktop) there are fewer positions than cards.
        const step = () => (items[1].offsetLeft - items[0].offsetLeft) || items[0].offsetWidth || 1;
        const positions = () => Math.max(1, items.length - Math.max(1, Math.round((track.clientWidth + 20) / step())) + 1);
        let dots = [], cur = 0, count = 0;
        const build = () => {
            count = positions();
            nav.innerHTML = arrow(-1)
                + `<div class="flex items-center gap-2" aria-hidden="true">${Array.from({ length: count }, () => `<span class="h-2 w-2 rounded-full transition-all ${light ? 'bg-white/40' : 'bg-brand-navy/25'}"></span>`).join('')}</div>`
                + arrow(1);
            dots = [...nav.querySelectorAll('span')];
            paint();
        };
        const paint = () => {
            cur = Math.min(count - 1, Math.max(0, Math.round(track.scrollLeft / step())));
            if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 4) cur = count - 1;
            dots.forEach((d, i) => {
                d.classList.toggle('w-6', i === cur);
                d.classList.toggle('w-2', i !== cur);
                d.classList.toggle(light ? 'bg-brand-gold' : 'bg-brand-red', i === cur);
                d.classList.toggle(light ? 'bg-white/40' : 'bg-brand-navy/25', i !== cur);
            });
        };
        nav.addEventListener('click', (e) => {
            const b = e.target.closest('button');
            if (!b) return;
            const to = Math.max(0, Math.min(count - 1, cur + Number(b.dataset.dir)));
            const max = track.scrollWidth - track.clientWidth;
            // centre the card on phones (one card visible), align it to the start when several are visible or the
            // row has a right offset (.geg-peek: the next card peeks in, so the current one sits at the start)
            const peek = track.classList.contains('geg-peek') && getComputedStyle(track).display === 'flex';
            const left = to === count - 1 ? max : peek ? to * step() : count === items.length ? items[to].offsetLeft - (track.clientWidth - items[to].offsetWidth) / 2 : to * step();
            track.scrollTo({ left: Math.max(0, Math.min(max, left)), behavior: 'smooth' });
        });
        track.addEventListener('scroll', () => requestAnimationFrame(paint), { passive: true });
        let rt; addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (positions() !== count) build(); else paint(); }, 150); });
        build();
    });
}
document.addEventListener('DOMContentLoaded', initCarousels);

/** Mouse drag-to-scroll for [data-drag-scroll] rows (touch already scrolls natively). */
function initDragScroll() {
    document.querySelectorAll('[data-drag-scroll]').forEach((el) => {
        let down = false, moved = false, startX = 0, startLeft = 0;
        // only rows that actually scroll at this width (e.g. a phone-only strip) get the grab cursor and the drag
        const scrolls = () => el.scrollWidth > el.clientWidth + 2;
        const grab = () => el.classList.toggle('cursor-grab', scrolls());
        grab();
        addEventListener('resize', grab);
        el.addEventListener('dragstart', (e) => e.preventDefault());
        el.addEventListener('pointerdown', (e) => {
            if (e.pointerType !== 'mouse' || e.button !== 0 || !scrolls()) return;
            down = true; moved = false; startX = e.clientX; startLeft = el.scrollLeft;
        });
        window.addEventListener('pointermove', (e) => {
            if (!down) return;
            const dx = e.clientX - startX;
            if (!moved && Math.abs(dx) > 5) {
                moved = true;
                el.classList.remove('snap-mandatory', 'cursor-grab');
                el.classList.add('cursor-grabbing', 'select-none');
                el.style.scrollSnapType = 'none';
            }
            if (moved) el.scrollLeft = startLeft - dx;
        });
        const end = () => {
            if (!down) return;
            down = false;
            if (moved) {
                el.classList.remove('cursor-grabbing', 'select-none');
                grab();
                el.style.scrollSnapType = '';
                el.classList.add('snap-mandatory');
            }
        };
        window.addEventListener('pointerup', end);
        window.addEventListener('pointercancel', end);
        // a drag must not count as a click on a card link
        el.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
    });
}
document.addEventListener('DOMContentLoaded', initDragScroll);

/* ------------------------------------------------------------------
 | Scroll reveal: a section marked data-reveal="<effect>" animates its
 | content in when it scrolls into view. Effects: up, rise, left, split
 | (first block from the left, last from the right), pop, zoom, blur,
 | fade. Rows marked data-reveal-stagger animate card by card. Nothing
 | is hidden for visitors who prefer reduced motion or without
 | IntersectionObserver, and the helper classes are removed once the
 | animation is done so hover effects on the cards work as normal.
 * ------------------------------------------------------------------ */
function initReveal() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
    const sections = [...document.querySelectorAll('[data-reveal]')];
    if (!sections.length) return;

    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const sec = entry.target;
            io.unobserve(sec);
            sec.classList.add('rv-in');
            const items = sec._rvItems || [];
            setTimeout(() => items.forEach((el) => {
                el.classList.remove('rv', 'rv-up', 'rv-rise', 'rv-left', 'rv-right', 'rv-pop', 'rv-zoom', 'rv-blur', 'rv-fade');
                el.style.removeProperty('--rv-d');
            }), 650 + Math.min(items.length, 7) * 110 + 300);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

    sections.forEach((sec) => {
        const effect = sec.dataset.reveal || 'up';
        // content blocks: the section's visible children (skip decorative backgrounds), or what is inside a lone wrapper
        let kids = [...sec.children].filter((c) => !c.matches('.absolute, [aria-hidden="true"], script, style'));
        if (kids.length === 1) kids = [...kids[0].children].filter((c) => !c.matches('.absolute, script, style'));
        if (!kids.length) return;
        const items = [];
        kids.forEach((k) => (k.hasAttribute('data-reveal-stagger') ? items.push(...k.children) : items.push(k)));
        items.forEach((el, i) => {
            let fx = effect;
            if (effect === 'split') fx = i === 0 ? 'left' : i === items.length - 1 ? 'right' : 'up';
            el.classList.add('rv', `rv-${fx}`);
            el.style.setProperty('--rv-d', `${Math.min(i, 6) * 110}ms`);
        });
        sec._rvItems = items;
        io.observe(sec);
    });
}
document.addEventListener('DOMContentLoaded', initReveal);

// Number counters: <dd data-count-to="18"> counts up from 0 the first time it scrolls into view.
// The real number is already in the HTML (no-JS, search engines, reduced motion), so nothing is lost if this does not run.
function initCounters() {
    const els = document.querySelectorAll('[data-count-to]');
    if (!els.length || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const run = (el) => {
        const to = parseInt(el.dataset.countTo, 10);
        if (!Number.isFinite(to) || to <= 0) return;
        const dur = 1600, t0 = performance.now();
        const tick = (now) => {
            const p = Math.min((now - t0) / dur, 1);
            el.textContent = String(Math.round(to * (1 - Math.pow(1 - p, 3))));   // ease-out
            if (p < 1) requestAnimationFrame(tick);
        };
        el.textContent = '0';
        requestAnimationFrame(tick);
    };
    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => { if (e.isIntersecting) { io.unobserve(e.target); run(e.target); } });
    }, { threshold: 0.6 });
    els.forEach((el) => io.observe(el));
}
document.addEventListener('DOMContentLoaded', initCounters);

// Date fields (Preferred travel date in the quiz, the popup and every enquiry form): the calendar opens on a click
// anywhere on the field, not only on the calendar icon. (Compact forms switch text -> date on focus, so by the click the type is date.)
document.addEventListener('click', (e) => {
    const f = e.target;
    if (f instanceof HTMLInputElement && f.type === 'date' && !f.readOnly && !f.disabled && typeof f.showPicker === 'function') {
        try { f.showPicker(); } catch (_) { /* already open or not allowed: the native icon still works */ }
    }
});

Alpine.start();

/*
| Footer tone: the footer is white by default; when the section right above it is
| white or light, it switches to dark navy (.is-dark) so the two never blend.
| A photo or gradient background counts as dark. A footer with a top margin sits
| under the white page background, so that also counts as light.
*/
function initFooterTone() {
    const footer = document.querySelector('[data-site-footer]');
    if (!footer) return;

    const rgba = (c) => (c.match(/[\d.]+/g) || []).map(Number);
    const isLight = ([r, g, b]) => (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255 > 0.6;
    const visible = (el) => {
        const cs = getComputedStyle(el);
        return !['SCRIPT', 'TEMPLATE', 'STYLE'].includes(el.tagName) && cs.display !== 'none' && cs.visibility !== 'hidden'
            && !['absolute', 'fixed'].includes(cs.position) && el.offsetHeight > 0;
    };
    // a full-size photo/overlay layer inside a section (absolute img, picture, video or tinted div)
    const hasCover = (el) => [...el.children].some((c) => {
        const cs = getComputedStyle(c);
        if (cs.position !== 'absolute' || c.offsetHeight < el.offsetHeight * 0.8) return false;
        if (c.matches('img, picture, video') || c.querySelector('img, video')) return true;
        const [, , , a = 1] = rgba(cs.backgroundColor);
        return cs.backgroundImage !== 'none' || a > 0.3;
    });

    const tone = () => {
        if (parseFloat(getComputedStyle(footer).marginTop) > 0) return 'light';
        let el = footer.previousElementSibling;
        while (el) {
            const cs = getComputedStyle(el);
            if (hasCover(el) || cs.backgroundImage.includes('url(')) return 'dark';
            if (cs.backgroundImage.includes('gradient')) {
                const first = cs.backgroundImage.match(/rgba?\([^)]+\)/);
                return first && isLight(rgba(first[0])) ? 'light' : 'dark';
            }
            const c = rgba(cs.backgroundColor);
            if ((c[3] ?? 1) > 0.5) return isLight(c) ? 'light' : 'dark';
            const kids = [...el.children].filter(visible);
            el = kids[kids.length - 1];
        }
        return 'light'; // nothing painted: the white page background shows
    };

    footer.classList.toggle('is-dark', tone() === 'light');
}
document.addEventListener('DOMContentLoaded', initFooterTone);

/*
| Eyebrows stay on one line (white-space: nowrap in app.css). On a narrow
| screen a long one ("Expert-led small-group tours • ...") is shrunk step by
| step until it fits its column; recalculated when the width changes.
*/
function fitEyebrows() {
    const els = [...document.querySelectorAll('.geg-eyebrow')];
    if (!els.length) return;
    const fit = () => els.forEach((el) => {
        el.style.fontSize = '';
        el.style.letterSpacing = '';
        const box = el.parentElement;
        if (!box || !el.offsetWidth) return; // hidden (e.g. a section hidden on phones)
        let size = parseFloat(getComputedStyle(el).fontSize);
        let track = 0.16;
        while (el.scrollWidth > box.clientWidth + 1 && size > 8) {
            size -= 0.5;
            track = Math.max(0.06, track - 0.02);
            el.style.fontSize = size + 'px';
            el.style.letterSpacing = track + 'em';
        }
    });
    fit();
    let w = window.innerWidth, t;
    window.addEventListener('resize', () => {
        if (window.innerWidth === w) return; // ignore mobile address-bar height changes
        w = window.innerWidth;
        clearTimeout(t);
        t = setTimeout(fit, 150);
    });
    document.fonts?.ready.then(fit);
}
document.addEventListener('DOMContentLoaded', fitEyebrows);

/*
| Sections with [data-tint-near-white] (the testimonial cards) are white by
| default; when the section right above OR right below them is white (or
| nothing is painted there, so the white page shows), they turn #f1faff so the
| two white blocks do not run together. Photo/gradient/coloured neighbours
| leave the section white.
*/
function initTintNearWhite() {
    const rgba = (c) => (c.match(/[\d.]+/g) || []).map(Number);
    const isWhite = ([r, g, b]) => r > 245 && g > 245 && b > 245;
    const shown = (el) => {
        const cs = getComputedStyle(el);
        return !['SCRIPT', 'TEMPLATE', 'STYLE'].includes(el.tagName) && cs.display !== 'none'
            && !['absolute', 'fixed'].includes(cs.position) && el.offsetHeight > 0;
    };
    // 'white' | 'other' | null (nothing painted at that edge of el)
    const edge = (el, fromTop) => {
        while (el) {
            const cs = getComputedStyle(el);
            if (cs.backgroundImage !== 'none') return 'other';
            if ([...el.children].some((c) => getComputedStyle(c).position === 'absolute' && c.offsetHeight >= el.offsetHeight * 0.8 && c.matches('img, picture, video, div'))) return 'other';
            const c = rgba(cs.backgroundColor);
            if ((c[3] ?? 1) > 0.5) return isWhite(c) ? 'white' : 'other';
            const kids = [...el.children].filter(shown);
            el = fromTop ? kids[0] : kids[kids.length - 1];
        }
        return null;
    };
    // the nearest visible element before/after el, climbing out of wrappers (stops at <body>)
    const neighbour = (el, before) => {
        for (let n = el; n && n !== document.body; n = n.parentElement) {
            let s = before ? n.previousElementSibling : n.nextElementSibling;
            while (s && !shown(s)) s = before ? s.previousElementSibling : s.nextElementSibling;
            if (s) return s;
        }
        return null;
    };
    document.querySelectorAll('[data-tint-near-white]').forEach((sec) => {
        const above = neighbour(sec, true), below = neighbour(sec, false);
        const near = (above && (edge(above, false) ?? 'white') === 'white') || (below && (edge(below, true) ?? 'white') === 'white');
        if (near) sec.style.backgroundColor = '#f1faff';
    });
}
document.addEventListener('DOMContentLoaded', initTintNearWhite);

// Lazy images inside a closed <details> (package itinerary days) are often never fetched when the day is opened
// (Chrome skips them while the content was hidden). Switch them to eager loading as soon as a <details> opens.
document.addEventListener('toggle', (e) => {
    const d = e.target;
    if (d instanceof HTMLDetailsElement && d.open) {
        d.querySelectorAll('img[loading="lazy"]').forEach((img) => { img.loading = 'eager'; });
    }
}, true);
