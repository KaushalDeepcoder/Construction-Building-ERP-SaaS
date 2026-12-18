// Submits the parent form when a field marked with `data-auto-submit` changes (e.g. list filters).
export function initAutoSubmit() {
    document.addEventListener("change", (event) => {
        const field = event.target.closest?.("[data-auto-submit]");
        if (field && field.form) {
            field.form.requestSubmit ? field.form.requestSubmit() : field.form.submit();
        }
    });
}
