// "Match me with a guide" quiz: shows one question at a time. Without JavaScript every question stays visible.
export const initMatchQuiz = () => {
    const form = document.querySelector('[data-match-quiz]');

    if (!form) {
        return;
    }

    const steps = Array.from(form.querySelectorAll('[data-match-step]'));
    const segments = Array.from(form.querySelectorAll('[data-match-segment]'));
    const progress = form.querySelector('[data-match-progress]');
    const progressText = form.querySelector('[data-match-progress-text]');
    const nav = form.querySelector('[data-match-nav]');
    const back = form.querySelector('[data-match-back]');
    const next = form.querySelector('[data-match-next]');
    const submit = form.querySelector('[data-match-submit]');

    if (steps.length === 0 || !nav || !back || !next) {
        return;
    }

    const last = steps.length - 1;
    let current = 0;
    let pointerDriven = false;
    let advanceTimer = null;

    const show = (index, moveFocus) => {
        current = Math.max(0, Math.min(last, index));

        steps.forEach((step, position) => {
            step.hidden = position !== current;
        });

        segments.forEach((segment, position) => {
            segment.classList.toggle('bg-ink', position <= current);
            segment.classList.toggle('bg-ink/15', position > current);
        });

        if (progressText) {
            progressText.textContent = `Question ${current + 1} of ${steps.length}`;
        }

        back.hidden = current === 0;
        next.hidden = current === last;

        if (submit) {
            submit.hidden = current !== last;
        }

        if (moveFocus) {
            const legend = steps[current].querySelector('legend');

            if (legend) {
                legend.focus({ preventScroll: true });
                legend.scrollIntoView({ block: 'nearest' });
            }
        }
    };

    const go = (index) => {
        window.clearTimeout(advanceTimer);
        show(index, true);
    };

    if (progress) {
        progress.hidden = false;
    }
    nav.hidden = false;
    show(0, false);

    back.addEventListener('click', () => go(current - 1));
    next.addEventListener('click', () => go(current + 1));

    // Registered on the form, so the city picker's own handler on the input has already run.
    form.addEventListener('keydown', (event) => {
        pointerDriven = false;

        if (event.key !== 'Enter' || event.defaultPrevented || current === last) {
            return;
        }

        if (event.target instanceof HTMLInputElement) {
            event.preventDefault();
            go(current + 1);
        }
    });

    form.addEventListener('pointerdown', (event) => {
        pointerDriven = event.target instanceof Element && event.target.closest('label') !== null;
    });

    // Picking a card with the mouse or a finger moves on; arrow keys never do.
    form.addEventListener('change', (event) => {
        const target = event.target;
        const wasPointer = pointerDriven;
        pointerDriven = false;

        if (!wasPointer || !(target instanceof HTMLInputElement) || target.type !== 'radio') {
            return;
        }

        if (current === 0 || current >= last) {
            return;
        }

        const from = current;
        window.clearTimeout(advanceTimer);
        advanceTimer = window.setTimeout(() => {
            if (current === from) {
                go(from + 1);
            }
        }, 150);
    });
};
