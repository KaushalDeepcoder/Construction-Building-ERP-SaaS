export function initSiteBudgetCurrency() {
    const select = document.querySelector("[data-budget-currency-select]");
    const symbolEl = document.querySelector("[data-budget-currency-symbol]");
    if (!select || !symbolEl) return;

    const syncSymbol = () => {
        const option = select.options[select.selectedIndex];
        const symbol = option?.dataset?.symbol || select.value || "";
        symbolEl.textContent = symbol;
    };

    select.addEventListener("change", syncSymbol);
    syncSymbol();
}
