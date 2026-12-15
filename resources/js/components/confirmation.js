export function initConfirmations() {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form) {
            return;
        }

        const message = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', (event) => {
        const printBtn = event.target.closest('[data-print]');
        if (printBtn) {
            event.preventDefault();
            window.print();
        }
    });
}
