export function initPermissionMatrix() {
    const matrix = document.querySelector('[data-permission-matrix]');
    if (!matrix) {
        return;
    }

    const getAllCheckboxes = () => Array.from(matrix.querySelectorAll('input[type="checkbox"][data-permission-checkbox]'));

    const updateCounts = () => {
        matrix.querySelectorAll('[data-module-card]').forEach((card) => {
            const boxes = Array.from(card.querySelectorAll('input[type="checkbox"][data-permission-checkbox]'));
            const checked = boxes.filter((b) => b.checked).length;
            const badge = card.querySelector('[data-module-count]');
            if (badge) {
                badge.textContent = `${checked}/${boxes.length}`;
            }
        });
    };

    matrix.addEventListener('click', (event) => {
        const selectAllBtn = event.target.closest('[data-select-all-permissions]');
        if (selectAllBtn) {
            getAllCheckboxes().forEach((cb) => {
                cb.checked = true;
            });
            updateCounts();
            return;
        }

        const clearAllBtn = event.target.closest('[data-clear-all-permissions]');
        if (clearAllBtn) {
            getAllCheckboxes().forEach((cb) => {
                cb.checked = false;
            });
            updateCounts();
            return;
        }

        const moduleSelectBtn = event.target.closest('[data-module-select-all]');
        if (moduleSelectBtn) {
            const card = moduleSelectBtn.closest('[data-module-card]');
            card?.querySelectorAll('input[type="checkbox"][data-permission-checkbox]').forEach((cb) => {
                cb.checked = true;
            });
            updateCounts();
            return;
        }

        const moduleClearBtn = event.target.closest('[data-module-clear]');
        if (moduleClearBtn) {
            const card = moduleClearBtn.closest('[data-module-card]');
            card?.querySelectorAll('input[type="checkbox"][data-permission-checkbox]').forEach((cb) => {
                cb.checked = false;
            });
            updateCounts();
            return;
        }

        const toggleCollapseBtn = event.target.closest('[data-module-toggle]');
        if (toggleCollapseBtn) {
            const card = toggleCollapseBtn.closest('[data-module-card]');
            const body = card?.querySelector('[data-module-body]');
            body?.classList.toggle('hidden');
        }
    });

    matrix.addEventListener('change', (event) => {
        if (event.target.matches('input[type="checkbox"][data-permission-checkbox]')) {
            updateCounts();
        }
    });

    const searchInput = matrix.querySelector('[data-permission-search]');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.trim().toLowerCase();
            matrix.querySelectorAll('[data-module-card]').forEach((card) => {
                const moduleLabel = (card.getAttribute('data-module-label') || '').toLowerCase();
                let visibleRows = 0;

                card.querySelectorAll('[data-permission-row]').forEach((row) => {
                    const text = (row.getAttribute('data-permission-text') || '').toLowerCase();
                    const matches = term === '' || moduleLabel.includes(term) || text.includes(term);
                    row.classList.toggle('hidden', !matches);
                    if (matches) {
                        visibleRows++;
                    }
                });

                card.classList.toggle('hidden', visibleRows === 0);
            });
        });
    }

    updateCounts();
}
