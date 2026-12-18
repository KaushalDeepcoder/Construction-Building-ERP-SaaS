export function initSiteStockTransferForm() {
    const form = document.querySelector("[data-site-stock-transfer-form]");
    const rows = form?.querySelector("[data-site-stock-items]");
    const template = form?.querySelector("template[data-site-stock-item-template]");
    const addButton = form?.querySelector("[data-add-site-stock-item]");

    if (!form || !rows || !template || !addButton) return;

    const renumber = () => {
        [...rows.querySelectorAll("[data-site-stock-item]")].forEach((row, index) => {
            row.querySelectorAll("[data-name-template]").forEach((input) => {
                input.name = input.dataset.nameTemplate.replace("__INDEX__", index);
            });
            const remove = row.querySelector("[data-remove-site-stock-item]");
            remove.hidden = rows.children.length === 1;
        });
    };

    addButton.addEventListener("click", () => {
        rows.append(template.content.cloneNode(true));
        renumber();
    });

    rows.addEventListener("click", (event) => {
        const remove = event.target.closest("[data-remove-site-stock-item]");
        if (!remove) return;
        remove.closest("[data-site-stock-item]")?.remove();
        renumber();
    });

    renumber();
}
