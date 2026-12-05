const ALL = 'all';

export const initFilterGroups = () => {
    document.querySelectorAll('[data-filter-group]').forEach((group) => {
        const buttons = group.querySelectorAll('[data-filter-value]');
        const items = group.querySelectorAll('[data-filter-item]');

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const value = button.dataset.filterValue;

                buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
                items.forEach((item) => {
                    item.hidden = value !== ALL && item.dataset.filterItem !== value;
                });
            });
        });
    });
};
