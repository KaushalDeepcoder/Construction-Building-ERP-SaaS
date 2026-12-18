export function initProfitLossReport() {
    document.querySelectorAll("[data-print-report]").forEach((button) => {
        button.addEventListener("click", () => window.print());
    });

    const root = document.querySelector("[data-profit-loss-report]");
    if (!root) {
        return;
    }

    const yearSelect = root.querySelector("[data-pl-year]");
    const form = root.querySelector("form");
    if (!yearSelect || !form) {
        return;
    }

    yearSelect.addEventListener("change", () => {
        const year = Number(yearSelect.value);
        if (!Number.isFinite(year) || year < 2000) {
            return;
        }
        const fromInput = form.querySelector('input[name="from"]');
        const toInput = form.querySelector('input[name="to"]');
        if (fromInput) {
            fromInput.value = `${year}-01-01`;
        }
        if (toInput) {
            toInput.value = `${year}-12-31`;
        }
    });
}
