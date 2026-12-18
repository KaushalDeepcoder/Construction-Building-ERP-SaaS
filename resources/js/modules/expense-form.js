// Expense create/edit form: currency preview, payment-method fields, product lines, notes and attachments.
export function initExpenseForm() {
    const itemsBody = document.getElementById("expense-items-body");
    const currSelect = document.getElementById("expense-currency");
    if (!itemsBody || !currSelect) return;

    const defaultCurrency = currSelect.dataset.defaultCurrency || "";
    const amountInput = document.getElementById("expense-amount");
    const autoBadge = document.getElementById("expense-auto-calc-badge");
    const rateWrap = document.getElementById("expense-rate-wrap");
    const rateInput = document.getElementById("expense-rate");
    const preview = document.getElementById("expense-base-preview");
    const methodSelect = document.getElementById("expense-method");
    const bankWrap = document.getElementById("expense-bank-wrap");
    const cashInHandWrap = document.getElementById("expense-cash-in-hand-wrap");
    const holderSelect = document.getElementById("expense-cash-holder");
    const siteSelect = document.getElementById("expense-site");
    const toggleProdBtn = document.getElementById("toggle-expense-products");
    const prodWrap = document.getElementById("expense-products-wrap");
    const productsTotal = document.getElementById("expense-products-total");
    const notesList = document.getElementById("expense-notes-list");
    const addNoteBtn = document.getElementById("add-exp-note");
    const fileInput = document.getElementById("expense-attachments-input");
    const fileNames = document.getElementById("expense-attachments-names");
    let nextItemIndex = itemsBody.querySelectorAll(".expense-item-row").length;

    function updateCurrencyUi() {
        const curr = currSelect.value || defaultCurrency;
        const amt = parseFloat(amountInput.value || 0);
        const rate = curr === defaultCurrency ? 1 : parseFloat(rateInput.value || 1);
        const foreign = curr !== defaultCurrency;
        rateWrap.classList.toggle("hidden", !foreign);
        preview.textContent = foreign && amt > 0 ? `≈ ${(amt * rate).toFixed(2)} ${defaultCurrency}` : "";
    }

    function recalcProducts() {
        let total = 0;
        let hasItems = false;
        const rows = itemsBody.querySelectorAll(".expense-item-row");
        rows.forEach((row, idx) => {
            row.querySelector(".exp-row-no").textContent = String(idx + 1);
            row.querySelector(".add-exp-item")?.classList.toggle("hidden", idx !== rows.length - 1);
            row.querySelector(".remove-exp-item")?.classList.toggle("hidden", rows.length <= 1);
            const qty = parseFloat(row.querySelector(".exp-qty")?.value || 0);
            const rate = parseFloat(row.querySelector(".exp-rate")?.value || 0);
            const amt = qty * rate;
            if (amt > 0) hasItems = true;
            total += amt;
            row.querySelector(".exp-line-amount").textContent = amt.toFixed(2);
        });
        productsTotal.textContent = total.toFixed(2);

        const auto = hasItems && !prodWrap.classList.contains("hidden");
        if (auto) amountInput.value = total.toFixed(2);
        amountInput.readOnly = auto;
        autoBadge.classList.toggle("hidden", !auto);
        updateCurrencyUi();
    }

    function syncMethodUi() {
        const method = methodSelect.value;
        const isCashInHand = method === "cash_in_hand";
        bankWrap.classList.toggle("hidden", method === "cash" || isCashInHand);
        cashInHandWrap?.classList.toggle("hidden", !isCashInHand);
    }

    // Only offer holders of the chosen site (holders without a site stay available).
    function syncHoldersToSite() {
        if (!holderSelect || !siteSelect) return;
        const siteId = siteSelect.value;
        let selectionHidden = false;
        Array.from(holderSelect.options).forEach((opt) => {
            if (!opt.value) return;
            const holderSite = opt.dataset.siteId || "";
            opt.hidden = siteId !== "" && holderSite !== "" && holderSite !== siteId;
            if (opt.hidden && opt.selected) selectionHidden = true;
        });
        if (selectionHidden) {
            holderSelect.value = "";
            holderSelect.dispatchEvent(new Event("change", { bubbles: true }));
        }
    }

    toggleProdBtn.addEventListener("click", () => {
        const isHidden = prodWrap.classList.toggle("hidden");
        toggleProdBtn.textContent = isHidden ? "+ Add products" : "− Hide products";
        recalcProducts();
    });

    itemsBody.addEventListener("click", (e) => {
        const target = e.target;
        if (target.classList.contains("toggle-prod-mode")) {
            const cell = target.closest("td");
            const nameInput = cell.querySelector(".exp-prod-name");
            const sel = cell.querySelector(".exp-prod-select");
            const showingSelect = !sel.classList.contains("hidden");
            sel.classList.toggle("hidden", showingSelect);
            nameInput.classList.toggle("hidden", !showingSelect);
            if (showingSelect) sel.value = "";
            target.textContent = showingSelect ? "Select from product list" : "Enter custom product name";
        } else if (target.classList.contains("add-exp-item")) {
            const sourceRow = target.closest(".expense-item-row") || itemsBody.querySelector(".expense-item-row");
            const clone = sourceRow.cloneNode(true);
            clone.querySelectorAll("input, select").forEach((el) => {
                if (el.name) el.name = el.name.replace(/items\[\d+\]/, `items[${nextItemIndex}]`);
                if (el.tagName === "SELECT") el.selectedIndex = 0;
                else el.value = "";
            });
            clone.querySelector(".exp-line-amount").textContent = "0.00";
            itemsBody.appendChild(clone);
            nextItemIndex++;
            recalcProducts();
        } else if (target.classList.contains("remove-exp-item") && itemsBody.querySelectorAll(".expense-item-row").length > 1) {
            target.closest(".expense-item-row").remove();
            recalcProducts();
        }
    });

    itemsBody.addEventListener("change", (e) => {
        if (!e.target.classList.contains("exp-prod-select")) return;
        const opt = e.target.options[e.target.selectedIndex];
        const row = e.target.closest(".expense-item-row");
        if (opt?.dataset?.name) row.querySelector(".exp-prod-name").value = opt.dataset.name;
        const rateField = row.querySelector(".exp-rate");
        if (opt?.dataset?.price && !rateField.value) rateField.value = opt.dataset.price;
        recalcProducts();
    });

    itemsBody.addEventListener("input", recalcProducts);

    const noteTemplate = notesList.querySelector(".expense-note-row");
    addNoteBtn.addEventListener("click", () => {
        const row = noteTemplate.cloneNode(true);
        row.querySelector("input").value = "";
        notesList.appendChild(row);
    });

    notesList.addEventListener("click", (e) => {
        if (e.target.classList.contains("remove-exp-note") && notesList.querySelectorAll(".expense-note-row").length > 1) {
            e.target.closest(".expense-note-row").remove();
        }
    });

    fileInput?.addEventListener("change", () => {
        const names = Array.from(fileInput.files || []).map((f) => f.name);
        fileNames.textContent = names.length ? `Selected: ${names.join(", ")}` : "";
    });

    currSelect.addEventListener("change", () => {
        const opt = currSelect.options[currSelect.selectedIndex];
        rateInput.value = currSelect.value === defaultCurrency ? "1" : opt?.dataset?.rate || "1";
        updateCurrencyUi();
    });
    amountInput.addEventListener("input", updateCurrencyUi);
    rateInput.addEventListener("input", updateCurrencyUi);
    methodSelect.addEventListener("change", syncMethodUi);
    siteSelect?.addEventListener("change", syncHoldersToSite);

    syncMethodUi();
    syncHoldersToSite();
    recalcProducts();
}
