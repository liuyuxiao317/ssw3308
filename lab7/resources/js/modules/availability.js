
export function initAvailability() {
    const select = document.querySelector('[data-availability-select]');
    const status = document.querySelector('[data-availability-status]');

    if (!select || !status) {
        return;
    }

    let controller = null;

    const render = (state, message) => {
        status.dataset.state = state;
        status.textContent = message;
    };

    const load = async (eventId) => {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        const url = (select.dataset.urlTemplate || '/events/__ID__/availability').replace('__ID__', eventId);

        render('loading', 'Checking availability…');

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            let payload;
            try {
                payload = await response.json();
            } catch {
                throw new Error('Response was not valid JSON');
            }

            if (!payload || typeof payload.seats_left !== 'number' || typeof payload.capacity !== 'number') {
                throw new Error('Unexpected payload shape');
            }

            if (payload.seats_left === 0) {
                render('empty', 'No seats left for this event.');
                return;
            }

            render('success', `${payload.seats_left} of ${payload.capacity} seats left.`);
        } catch (error) {
            if (error.name === 'AbortError') {
                return; 
            }

            render('error', 'Could not load availability. Please try again.');
        }
    };

    select.addEventListener('change', () => load(select.value));
    load(select.value);
}
