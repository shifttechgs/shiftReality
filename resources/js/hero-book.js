import { initDropdowns } from './ui/select.js';
import { initDatePickers } from './ui/date-picker.js';

/**
 * The home hero's booking card (partials/hero-book): the time list follows
 * the picked day (each day option carries its open slots), − / + keep the
 * guests within 1 … max, and the total follows. Day opens as a calendar of
 * the bookable fortnight (ui/date-picker.js), Time as the site's own
 * dropdown (ui/select.js). The server checks the pick either
 * way (BookingController@send).
 */
export function initHeroBook() {
    const form = document.querySelector('[data-hero-book]');
    if (!form) return;
    initBooker(form);

    const day    = form.querySelector('[data-hero-day]');
    const time   = form.querySelector('[data-hero-time]');
    const people = form.querySelector('[data-hero-people]');
    const total  = form.querySelector('[data-hero-total]');
    if (!day || !time || !people) return;

    const price = parseFloat(form.dataset.price) || 0;
    const min   = parseInt(people.min, 10) || 1;
    const max   = parseInt(people.max, 10) || 99;
    const money = (n) => '$' + (Number.isInteger(n) ? n : n.toFixed(2));
    const count = () => Math.min(max, Math.max(min, parseInt(people.value, 10) || min));

    // Keep the picked time if the new day has it, else its first slot
    const fillTimes = () => {
        const slots = JSON.parse(day.selectedOptions[0]?.dataset.slots || '[]');
        const kept  = time.value;
        time.replaceChildren(...slots.map((slot) => new Option(slot, slot, false, slot === kept)));
    };

    const update = () => { if (total) total.textContent = money(price * count()); };

    day.addEventListener('change', fillTimes);
    people.addEventListener('input', update);
    people.addEventListener('change', () => { people.value = count(); update(); });
    form.querySelectorAll('[data-hero-count]').forEach((btn) => btn.addEventListener('click', () => {
        people.value = Math.min(max, Math.max(min, count() + parseInt(btn.dataset.heroCount, 10)));
        update();
    }));

    initDatePickers(form);
    initDropdowns(form);
}

/**
 * The booker around the card: the Book My Spot pill opens it (the card grows
 * out of the pill's shape, see .walk__booker in app.css), × or Esc folds it
 * back. Focus goes to the first field on opening and back to the pill on
 * closing. Esc is left to an open calendar or dropdown first.
 */
function initBooker(form) {
    const booker = form.closest('[data-booker]');
    const open   = booker?.querySelector('[data-booker-open]');
    const close  = form.querySelector('[data-booker-close]');
    if (!booker || !open) return;

    // the card starts from the pill's own size
    const measure = () => {
        booker.style.setProperty('--open-w', `${open.offsetWidth}px`);
        booker.style.setProperty('--open-h', `${open.offsetHeight}px`);
    };
    measure();
    window.addEventListener('resize', measure);

    const set = (on, focus = true) => {
        booker.classList.toggle('is-open', on);
        open.setAttribute('aria-expanded', String(on));
        form.inert = !on;
        if (!focus) return;
        // the first field you can see (the real selects sit hidden under their dressed buttons)
        const first = () => [...form.querySelectorAll('button:not([data-booker-close]), select, input')]
            .find((el) => el.offsetParent && getComputedStyle(el).opacity !== '0' && !el.classList.contains('dropdown__native'));
        if (on) setTimeout(() => first()?.focus({ preventScroll: true }), 350);
        else open.focus({ preventScroll: true });
    };
    set(booker.classList.contains('is-open'), false);

    open.addEventListener('click', () => set(true));
    close?.addEventListener('click', () => set(false));
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !e.defaultPrevented && booker.classList.contains('is-open')) set(false);
    });
}
