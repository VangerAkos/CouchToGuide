const STORAGE_KEY = 'ctg:saved-items';

const readSaved = () => {
    try {
        const stored = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? '[]');
        return new Set(Array.isArray(stored) ? stored : []);
    } catch {
        return new Set();
    }
};

const writeSaved = (saved) => {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify([...saved]));
    } catch {
        return;
    }
};

const render = (button, isSaved) => {
    button.setAttribute('aria-pressed', String(isSaved));
    button.setAttribute('aria-label', isSaved ? button.dataset.labelRemove : button.dataset.labelSave);
};

export const initSaveButtons = () => {
    const buttons = document.querySelectorAll('[data-save-button]');

    if (!buttons.length) {
        return;
    }

    const saved = readSaved();

    buttons.forEach((button) => {
        const id = button.dataset.saveButton;
        render(button, saved.has(id));

        button.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            if (saved.has(id)) {
                saved.delete(id);
            } else {
                saved.add(id);
            }

            writeSaved(saved);
            document.querySelectorAll(`[data-save-button="${CSS.escape(id)}"]`).forEach((match) => render(match, saved.has(id)));
        });
    });
};
