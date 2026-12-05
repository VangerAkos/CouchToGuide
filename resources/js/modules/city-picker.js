// Searchable city box: shows every city on focus and narrows the list while typing.
const fold = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/gi, 'd').toLowerCase().trim();

export const initCityPickers = () => {
    document.querySelectorAll('[data-city-picker]').forEach((picker) => {
        const input = picker.querySelector('[data-city-input]');
        const list = picker.querySelector('[data-city-list]');
        const empty = picker.querySelector('[data-city-empty]');
        const options = Array.from(picker.querySelectorAll('[data-city-option]'));

        if (!input || !list || options.length === 0) {
            return;
        }

        let active = -1;
        const visible = () => options.filter((option) => !option.hidden);

        const setActive = (index) => {
            const shown = visible();
            active = shown.length === 0 ? -1 : (index + shown.length) % shown.length;
            options.forEach((option) => option.setAttribute('aria-selected', 'false'));

            if (active >= 0) {
                shown[active].setAttribute('aria-selected', 'true');
                shown[active].scrollIntoView({ block: 'nearest' });
                input.setAttribute('aria-activedescendant', shown[active].id);
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        };

        const filter = (text) => {
            const needle = fold(text);
            let matches = 0;

            options.forEach((option) => {
                const isAll = option.dataset.value === '';
                const match = needle === '' || (!isAll && fold(option.dataset.search || '').includes(needle));
                option.hidden = !match;
                matches += match ? 1 : 0;
            });

            if (empty) {
                empty.hidden = matches > 0;
            }
            setActive(-1);
        };

        const open = (showAll) => {
            filter(showAll ? '' : input.value);
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };

        const close = () => {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            setActive(-1);
        };

        const choose = (option) => {
            input.value = option.dataset.value || '';
            close();
        };

        // Focus or click shows the full list, so every city can be seen even when one is already chosen.
        input.addEventListener('focus', () => open(true));
        input.addEventListener('click', () => {
            if (list.hidden) {
                open(true);
            }
        });
        input.addEventListener('input', () => open(false));

        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (list.hidden) {
                    open(true);
                }
                setActive(active + (event.key === 'ArrowDown' ? 1 : -1));
            } else if (event.key === 'Enter' && !list.hidden && active >= 0) {
                event.preventDefault();
                choose(visible()[active]);
            } else if (event.key === 'Escape' && !list.hidden) {
                event.preventDefault();
                close();
            } else if (event.key === 'Tab') {
                close();
            }
        });

        options.forEach((option) => {
            // mousedown fires before the input loses focus, so the choice is not lost.
            option.addEventListener('mousedown', (event) => {
                event.preventDefault();
                choose(option);
            });
        });

        document.addEventListener('click', (event) => {
            if (!picker.contains(event.target)) {
                close();
            }
        });
    });
};

// The "All cities" page: narrows the cards while typing. Pressing Search does the same on the server.
export const initCityGridSearch = () => {
    const input = document.querySelector('[data-city-grid-search]');
    const items = Array.from(document.querySelectorAll('[data-city-grid-item]'));
    const empty = document.querySelector('[data-city-grid-empty]');
    const count = document.querySelector('[data-city-grid-count]');

    if (!input || items.length === 0) {
        return;
    }

    input.addEventListener('input', () => {
        const needle = fold(input.value);
        let shown = 0;

        items.forEach((item) => {
            const match = needle === '' || fold(item.dataset.search || '').includes(needle);
            item.hidden = !match;
            shown += match ? 1 : 0;
        });

        if (empty) {
            empty.hidden = shown > 0;
        }
        if (count) {
            count.textContent = String(shown);
        }
    });
};
