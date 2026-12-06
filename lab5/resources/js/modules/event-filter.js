
export function initEventFilter() {
    const form = document.querySelector('[data-event-filter]');
    if (!form) {
        return;
    }

    const status = document.querySelector('[data-filter-status]');
    const search = form.querySelector('[name="q"]');
    const category = form.querySelector('[name="category"]');
    const availability = form.querySelector('[name="availability"]');

    const cards = Array.from(document.querySelectorAll('[data-event-card]'));
    if (cards.length === 0) {
        return;
    }

    let timer = null;

    const apply = () => {
        const term = (search?.value ?? '').trim().toLowerCase();
        const chosenCategory = category?.value ?? '';
        const chosenAvailability = availability?.value ?? '';

        let visible = 0;

        cards.forEach((card) => {
            const haystack = `${card.dataset.title ?? ''} ${card.dataset.venue ?? ''}`.toLowerCase();
            const matchesSearch = term === '' || haystack.includes(term);
            const matchesCategory = chosenCategory === '' || card.dataset.category === chosenCategory;
            const matchesAvailability =
                chosenAvailability === '' || card.dataset.availability === chosenAvailability;

            const matches = matchesSearch && matchesCategory && matchesAvailability;
            card.hidden = !matches;

            if (matches) {
                visible += 1;
            }
        });

        if (status) {
            const noun = cards.length === 1 ? 'event' : 'events';
            status.textContent =
                visible === cards.length
                    ? `Showing all ${cards.length} ${noun} on this page.`
                    : `Showing ${visible} of ${cards.length} ${noun} on this page.`;
        }
    };

    const schedule = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(apply, 120);
    };

    search?.addEventListener('input', schedule);
    category?.addEventListener('change', apply);
    availability?.addEventListener('change', apply);

    // The form may be submitted normally (no preventDefault): with JavaScript
    // disabled the same controls still filter on the server.
    apply();
}
