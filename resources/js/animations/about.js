import { prefersReducedMotion, clamp } from '../utils/motion.js';

/**
 * The About section in motion. The photo opens out of a small triangle on
 * the picture's logo (the figure's data-reveal-at, as % of the frame) until
 * it fills its frame, as the section comes up the screen — tied to the
 * scroll and smoothed, closing again going back up — then drifts inside its
 * frame as you scroll past. The words come in once, in order: the intro
 * rises line by line from behind masks, the pill,
 * the stats' hairline draws across and the numbers (count-up.js) follow;
 * the map pin drops in by the address.
 * Once open, the frame is a slideshow of the rooms (2026-12-17): every AUTO ms
 * the next photo opens out of a small triangle in the middle until it holds
 * the frame, and the room's name on the frame changes. The clock waits while
 * the pointer or keyboard focus is on the photo (and carries on from where it
 * stopped), off screen and in a hidden tab; the pause button stops it, and
 * its ring fills up to the next photo.
 * Reduced motion / no JS: all simply there, the first photo only.
 */
const OPEN   = [0.92, 0.3];   // the photo opens as its top goes from 92% to 30% of the screen…
const START  = 0.09;          // …from a triangle this big (its circumradius, a share of the frame's width)
const ZOOM   = [1.3, 1.1];    // the picture settles from this scale to this as it opens
const DRIFT  = 0.05;          // then drifts this much inside the frame (a share of its height)
const FOLLOW = 0.1;           // how fast it catches up with the scroll, per frame
const SHOWN  = 2600;          // ms after the words come in that the intro goes back to plain text
const AUTO   = 3500;          // the slideshow's wait on each photo (ms)…
const SWAP   = 1900;          // …and how long the next one takes to open (ms, as the CSS)

const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

export function initAbout() {
    const root = document.querySelector('.about');
    if (!root || prefersReducedMotion()) return;
    root.classList.add('about--live');

    // ── The intro, split into its lines (each rises from behind a mask) ──
    const text = root.querySelector('.about__text');
    const plain = text.innerHTML;
    let shown = false;
    const splitLines = () => {
        text.innerHTML = plain;
        const words = text.textContent.trim().split(/\s+/);
        text.textContent = '';
        const spans = words.map((w, i) => {
            const s = document.createElement('span');
            s.textContent = w;
            text.append(s, i < words.length - 1 ? ' ' : '');
            return s;
        });
        const lines = [];
        let top = null;
        spans.forEach((s) => {
            if (s.offsetTop !== top) { lines.push([]); top = s.offsetTop; }
            lines[lines.length - 1].push(s.textContent);
        });
        text.textContent = '';
        lines.forEach((line, i) => {
            const row = document.createElement('span');
            row.className = 'about__row';
            const inner = document.createElement('span');
            inner.style.setProperty('--i', String(i));
            inner.textContent = line.join(' ') + (i < lines.length - 1 ? ' ' : '');
            row.append(inner);
            text.append(row);
        });
    };
    splitLines();
    let resizeT = 0;
    window.addEventListener('resize', () => {
        if (shown) return;
        clearTimeout(resizeT);
        resizeT = setTimeout(splitLines, 150);
    });

    new IntersectionObserver(([e], io) => {
        if (!e.isIntersecting) return;
        io.disconnect();
        shown = true;
        root.classList.add('is-in');
        // once they're up, plain text again (the lines were cut for this width)
        setTimeout(() => { text.innerHTML = plain; }, SHOWN);
    }, { threshold: 0.35 }).observe(root.querySelector('.about__main'));

    // ── The photo, opening out of a triangle on its logo ──
    const photo = root.querySelector('.about__photo');
    const img = photo?.querySelector('.about__frame');   // the frame opens, with every slide in it
    if (!img) return;
    const slideshow = initSlides(photo);
    const [ax, ay] = (photo.dataset.revealAt || '50 40').split(' ').map((v) => Number(v) / 100);

    let q = 0, raf = 0, seen = false;
    const draw = () => {
        raf = 0;
        const r = photo.getBoundingClientRect(), vh = window.innerHeight;
        const to = clamp((vh * OPEN[0] - r.top) / (vh * (OPEN[0] - OPEN[1])), 0, 1);
        q += (to - q) * FOLLOW;
        if (Math.abs(to - q) < 0.0005) q = to;
        const e = easeInOut(q);

        const w = r.width, h = r.height;
        const cx = ax * w, cy = ay * h;
        // grows (evenly, as if coming closer) until it holds the whole frame
        const r0 = START * w, rEnd = 2.2 * Math.hypot(Math.max(cx, w - cx), Math.max(cy, h - cy));
        const rad = r0 * Math.pow(rEnd / r0, e);
        img.style.clipPath = e >= 1 ? '' : `polygon(${cx.toFixed(1)}px ${(cy - rad).toFixed(1)}px, ${(cx + 0.866 * rad).toFixed(1)}px ${(cy + rad / 2).toFixed(1)}px, ${(cx - 0.866 * rad).toFixed(1)}px ${(cy + rad / 2).toFixed(1)}px)`;

        const pass = clamp((vh - r.top) / (vh + h), 0, 1) - 0.5;   // -0.5 → 0.5 as it scrolls past
        const zoom = ZOOM[0] + (ZOOM[1] - ZOOM[0]) * e;
        img.style.transformOrigin = `${(ax * 100).toFixed(1)}% ${(ay * 100).toFixed(1)}%`;
        img.style.transform = `translateY(${(-pass * DRIFT * 100).toFixed(2)}%) scale(${zoom.toFixed(4)})`;

        slideshow?.tick(e >= 1);
        if (seen) raf = requestAnimationFrame(draw);
    };
    new IntersectionObserver(([e]) => {
        seen = e.isIntersecting;
        if (seen) slideshow?.restart();   // coming back on screen, the wait starts over
        if (seen && !raf) raf = requestAnimationFrame(draw);
    }, { rootMargin: '15% 0px' }).observe(photo);
    draw();
}

// The slideshow in the frame: tick(open) runs every frame while it's on screen
function initSlides(photo) {
    const slides = [...photo.querySelectorAll('.about__slide')];
    const n = slides.length;
    if (n < 2) return null;
    const name = photo.querySelector('[data-about-name]');
    const btn  = photo.querySelector('[data-about-pause]');

    let current = 0, lastStep = performance.now(), heldFor = 0;
    let held = false, paused = false, busy = false;

    const go = async () => {
        busy = true;
        const was = slides[current];
        current = (current + 1) % n;
        const next = slides[current];
        try { await next.decode(); } catch { /* shows when it can */ }

        slides.forEach((s) => s !== was && s.classList.remove('is-prev'));
        was.classList.remove('is-on');
        was.classList.add('is-prev');
        was.setAttribute('aria-hidden', 'true');
        next.classList.add('is-before', 'is-on');
        next.removeAttribute('aria-hidden');
        void next.offsetWidth;
        next.classList.remove('is-before');

        if (name) {
            name.classList.add('is-swapping');
            setTimeout(() => { name.textContent = next.dataset.name; name.classList.remove('is-swapping'); }, 400);
        }
        setTimeout(() => { if (slides[current] !== was) was.classList.remove('is-prev'); }, SWAP);
        lastStep = performance.now();
        heldFor = 0;
        busy = false;
    };

    const live = () => name?.setAttribute('aria-live', paused || held ? 'polite' : 'off');
    const hold = (on) => {
        if (on === held) return;
        const now = performance.now();
        if (on && !paused) heldFor = Math.min(AUTO, now - lastStep);
        if (!on && !paused) lastStep = now - heldFor;   // carry on from where it stopped
        held = on;
        live();
    };
    photo.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') hold(true); });
    photo.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') hold(false); });
    photo.addEventListener('focusin', () => hold(true));
    photo.addEventListener('focusout', (e) => { if (!photo.contains(e.relatedTarget)) hold(false); });
    btn?.addEventListener('click', () => {
        const now = performance.now();
        if (!paused && !held) heldFor = Math.min(AUTO, now - lastStep);
        paused = !paused;
        if (!paused && !held) lastStep = now - heldFor;
        btn.setAttribute('aria-pressed', String(paused));
        btn.setAttribute('aria-label', paused ? 'Play the slideshow' : 'Pause the slideshow');
        live();
    });

    const restart = () => { if (!paused && !held) { lastStep = performance.now(); heldFor = 0; } };
    document.addEventListener('visibilitychange', () => { if (!document.hidden) restart(); });

    return {
        restart,
        tick(open) {
            const now = performance.now();
            let p = 0;
            if (paused || held) p = heldFor / AUTO;
            else if (!open || busy) lastStep = now;   // the wait starts once the photo has opened
            else {
                p = (now - lastStep) / AUTO;
                if (p >= 1) { go(); p = 0; }
            }
            btn?.style.setProperty('--auto', Math.min(1, p).toFixed(4));
        },
    };
}
