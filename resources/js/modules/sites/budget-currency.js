export function initSiteBudgetCurrency() {
    const select = document.querySelector("[data-budget-currency-select]");
    const symbolEl = document.querySelector("[data-budget-currency-symbol]");
    if (!select || !symbolEl) return;

    const rateWrap = document.querySelector("[data-budget-rate-wrap]");
    const rateInput = document.querySelector("[data-budget-rate]");

    const sync = (currencyChanged) => {
        const option = select.options[select.selectedIndex];
        symbolEl.textContent = option?.dataset?.symbol || select.value || "";

        if (!rateWrap || !rateInput) return;
        const isDefault = option?.dataset?.default === "1";
        rateWrap.classList.toggle("hidden", isDefault);
        if (!currencyChanged) return;

        // Keep the site's saved rate when switching back to its original currency.
        rateInput.value = select.value === rateInput.dataset.initialCurrency
            ? rateInput.dataset.initialRate
            : option?.dataset?.rate || "1";
    };

    select.addEventListener("change", () => sync(true));
    sync(false);
}
