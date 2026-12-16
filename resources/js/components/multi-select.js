export function initMultiSelects() {
    const MAX_VISIBLE_UNFILTERED = 100;

    document.querySelectorAll("[data-multi-select]").forEach((container) => {
        if (container.dataset.msBound === "1") return;
        container.dataset.msBound = "1";

        const toggleBtn = container.querySelector("[data-ms-toggle]");
        const panel = container.querySelector("[data-ms-panel]");
        const chevron = container.querySelector("[data-ms-chevron]");
        const chipsContainer = container.querySelector("[data-ms-chips]");
        const placeholderEl = container.querySelector("[data-ms-placeholder]");
        const countBadge = container.querySelector("[data-ms-count]");
        const searchInput = container.querySelector("[data-ms-search]");
        const summaryEl = container.querySelector("[data-ms-summary]");
        const clearBtn = container.querySelector("[data-ms-clear]");
        const noResultsEl = container.querySelector("[data-ms-no-results]");
        const checkboxes = Array.from(container.querySelectorAll('input[type="checkbox"]'));
        const items = Array.from(container.querySelectorAll("[data-ms-item]"));

        const renderChips = () => {
            if (!chipsContainer) return;
            chipsContainer.querySelectorAll("[data-ms-chip]").forEach((el) => el.remove());

            const checked = checkboxes.filter((cb) => cb.checked);
            if (placeholderEl) {
                placeholderEl.classList.toggle("hidden", checked.length > 0);
            }
            if (countBadge) {
                countBadge.textContent = `${checked.length} selected`;
            }

            const maxChips = 4;
            checked.slice(0, maxChips).forEach((cb) => {
                const chip = document.createElement("span");
                chip.dataset.msChip = "1";
                chip.className = "inline-flex items-center gap-1 rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300";

                const text = document.createElement("span");
                text.textContent = cb.dataset.label || cb.value;
                chip.appendChild(text);

                const removeBtn = document.createElement("button");
                removeBtn.type = "button";
                removeBtn.textContent = "×";
                removeBtn.className = "ml-0.5 text-brand-500 hover:text-brand-800";
                removeBtn.addEventListener("click", (e) => {
                    e.stopPropagation();
                    cb.checked = false;
                    renderChips();
                    applyFilter();
                });
                chip.appendChild(removeBtn);

                chipsContainer.appendChild(chip);
            });

            if (checked.length > maxChips) {
                const more = document.createElement("span");
                more.dataset.msChip = "1";
                more.className = "inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300";
                more.textContent = `+${checked.length - maxChips} more`;
                chipsContainer.appendChild(more);
            }
        };

        const applyFilter = () => {
            const term = (searchInput?.value || "").trim().toLowerCase();
            let matches = 0;
            let shown = 0;

            items.forEach((item) => {
                const label = (item.dataset.msLabel || "").toLowerCase();
                const cb = item.querySelector('input[type="checkbox"]');
                const isMatch = term === "" || label.includes(term);

                if (!isMatch) {
                    item.classList.add("hidden");
                    return;
                }

                matches++;
                // When list is large (500+) and no search term is typed, show checked items + first 100
                if (term === "" && items.length > MAX_VISIBLE_UNFILTERED && !cb?.checked && shown >= MAX_VISIBLE_UNFILTERED) {
                    item.classList.add("hidden");
                } else {
                    item.classList.remove("hidden");
                    shown++;
                }
            });

            if (noResultsEl && items.length > 0) {
                noResultsEl.classList.toggle("hidden", matches > 0);
            }

            if (summaryEl) {
                if (term === "" && items.length > MAX_VISIBLE_UNFILTERED) {
                    summaryEl.textContent = `Showing ${shown} of ${items.length} (type to search all)`;
                } else if (term !== "") {
                    summaryEl.textContent = `${matches} matching of ${items.length}`;
                } else {
                    summaryEl.textContent = `${items.length} total`;
                }
            }
        };

        const setOpen = (open) => {
            if (!panel) return;
            panel.classList.toggle("hidden", !open);
            chevron?.classList.toggle("rotate-180", open);
            if (open) {
                applyFilter();
                searchInput?.focus();
            }
        };

        toggleBtn?.addEventListener("click", () => {
            const isOpen = panel && !panel.classList.contains("hidden");
            setOpen(!isOpen);
        });

        document.addEventListener("click", (e) => {
            if (!container.contains(e.target)) {
                setOpen(false);
            }
        });

        container.addEventListener("keydown", (e) => {
            if (e.key === "Escape") {
                setOpen(false);
            }
        });

        checkboxes.forEach((cb) => {
            cb.addEventListener("change", renderChips);
        });

        searchInput?.addEventListener("input", applyFilter);

        clearBtn?.addEventListener("click", () => {
            checkboxes.forEach((cb) => {
                cb.checked = false;
            });
            renderChips();
            applyFilter();
        });

        renderChips();
        applyFilter();
    });
}
