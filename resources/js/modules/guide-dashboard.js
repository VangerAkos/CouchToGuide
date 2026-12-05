// Guide workspace helpers.
// - [data-toggle-pressed]: on/off chips (meeting slots, spoken languages).
// - [data-guide-action]: buttons whose backend endpoints don't exist yet. They carry
//   the action name + ids (data-booking-id, data-tour-id, …) so they can be wired up
//   later; until then a short notice explains why nothing was saved.

const NOT_CONNECTED = "This action isn't connected to the backend yet.";

let toastTimer;

const showToast = (message) => {
    const toast = document.querySelector('[data-guide-toast]');

    if (!toast) {
        return;
    }

    toast.textContent = message;
    toast.hidden = false;

    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.hidden = true;
    }, 2800);
};

export const initGuideDashboard = () => {
    document.querySelectorAll('[data-toggle-pressed]').forEach((button) => {
        button.addEventListener('click', () => {
            const pressed = button.getAttribute('aria-pressed') === 'true';
            button.setAttribute('aria-pressed', String(!pressed));
        });
    });

    document.querySelectorAll('[data-guide-action]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            showToast(NOT_CONNECTED);
        });
    });
};
