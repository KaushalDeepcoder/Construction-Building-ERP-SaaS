let select2Counter = 0;
let activePanel = null;
let activeCloseFn = null;

function closeActivePanel() {
    if (activeCloseFn) {
        activeCloseFn();
    }
}

export function initSelectPickers(root = document) {
    if (!root || typeof root.querySelectorAll !== "function") {
        return;
    }

    root.querySelectorAll("select").forEach((select) => {
        if (select._erpSelect2) {
            return;
        }
        if (
            select.multiple ||
            select.hasAttribute("data-native-select") ||
            select.hasAttribute("data-no-select2") ||
            select.classList.contains("flatpickr-monthDropdown-months") ||
            select.closest("template") ||
            select.closest(".flatpickr-calendar")
        ) {
            return;
        }

        // Remove stale cloned wrapper if this row was created via cloneNode(true)
        const nextEl = select.nextElementSibling;
        if (nextEl && nextEl.classList.contains("erp-select2-wrap")) {
            nextEl.remove();
        }

        const uid = ++select2Counter;
        select.dataset.erpSelect2 = String(uid);

        const isCompact = select.classList.contains("h-9");
        const heightClass = isCompact ? "h-9" : "h-10";

        // Keep native select in DOM for form submission & required validation, visually hidden
        select.style.position = "absolute";
        select.style.width = "1px";
        select.style.height = "1px";
        select.style.opacity = "0";
        select.style.pointerEvents = "none";
        select.style.margin = "0";
        select.style.padding = "0";
        select.tabIndex = -1;

        const wrap = document.createElement("div");
        wrap.className = "erp-select2-wrap relative w-full";
        wrap.dataset.erpSelect2For = String(uid);

        const trigger = document.createElement("button");
        trigger.type = "button";
        trigger.className = `erp-select2-trigger flex ${heightClass} w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 text-left text-sm text-gray-800 transition hover:border-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100`;

        const labelSpan = document.createElement("span");
        labelSpan.className = "flex min-w-0 flex-1 items-center gap-2 truncate";

        const chevron = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        chevron.setAttribute("class", "h-4 w-4 shrink-0 text-gray-400");
        chevron.setAttribute("viewBox", "0 0 20 20");
        chevron.setAttribute("fill", "currentColor");
        chevron.innerHTML =
            '<path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />';

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevron);
        wrap.appendChild(trigger);
        select.insertAdjacentElement("afterend", wrap);

        function syncLabel() {
            const isHidden = select.classList.contains("hidden") || select.style.display === "none";
            wrap.classList.toggle("hidden", isHidden);

            const opt = select.options[select.selectedIndex];
            const text = opt ? opt.textContent.trim() : "Select...";
            const img = opt?.dataset?.image || "";
            const isPlaceholder = !opt || opt.value === "";

            labelSpan.innerHTML = "";
            if (img) {
                const thumb = document.createElement("img");
                thumb.src = img;
                thumb.alt = "";
                thumb.className = "h-5 w-5 shrink-0 rounded border border-gray-200 object-cover dark:border-gray-700";
                labelSpan.appendChild(thumb);
            }
            const textEl = document.createElement("span");
            textEl.className = `truncate ${isPlaceholder ? "text-gray-400 dark:text-gray-500" : ""}`;
            textEl.textContent = text;
            labelSpan.appendChild(textEl);

            trigger.disabled = select.disabled;
            if (select.disabled) {
                trigger.classList.add("opacity-60", "cursor-not-allowed");
            } else {
                trigger.classList.remove("opacity-60", "cursor-not-allowed");
            }
        }

        function openDropdown() {
            if (select.disabled) return;
            if (activePanel && activePanel._ownerUid === uid) {
                closeActivePanel();
                return;
            }
            closeActivePanel();

            const panel = document.createElement("div");
            panel._ownerUid = uid;
            panel.className =
                "erp-select2-panel fixed z-[9999] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl ring-1 ring-black/5 dark:border-gray-700 dark:bg-gray-900";

            const searchWrap = document.createElement("div");
            searchWrap.className = "border-b border-gray-100 p-2 dark:border-gray-800";

            const searchInput = document.createElement("input");
            searchInput.type = "text";
            searchInput.placeholder = "Search...";
            searchInput.className =
                "h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100";
            searchWrap.appendChild(searchInput);

            const list = document.createElement("div");
            list.className = "max-h-60 overflow-y-auto py-1";

            panel.appendChild(searchWrap);
            panel.appendChild(list);
            document.body.appendChild(panel);

            let highlightedIdx = -1;
            let visibleItems = [];

            function positionPanel() {
                const rect = trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                const panelHeight = Math.min(290, panel.scrollHeight || 260);
                const openAbove = spaceBelow < panelHeight && rect.top > spaceBelow;

                panel.style.left = `${Math.max(8, rect.left)}px`;
                panel.style.width = `${Math.max(rect.width, 220)}px`;
                panel.style.maxWidth = `${window.innerWidth - 16}px`;

                if (openAbove) {
                    panel.style.top = "auto";
                    panel.style.bottom = `${window.innerHeight - rect.top + 4}px`;
                } else {
                    panel.style.bottom = "auto";
                    panel.style.top = `${rect.bottom + 4}px`;
                }
            }

            function renderOptions(query = "") {
                const q = query.trim().toLowerCase();
                list.innerHTML = "";
                visibleItems = [];
                highlightedIdx = -1;

                const opts = Array.from(select.options);
                opts.forEach((opt) => {
                    if (opt.hidden) return;
                    const text = opt.textContent.trim();
                    if (q && !text.toLowerCase().includes(q)) return;

                    const item = document.createElement("button");
                    item.type = "button";
                    const isSelected = opt.value === select.value;
                    item.className = `flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm transition ${
                        isSelected
                            ? "bg-brand-50 font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300"
                            : "text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800"
                    }`;

                    const img = opt.dataset?.image || "";
                    if (img) {
                        const thumb = document.createElement("img");
                        thumb.src = img;
                        thumb.alt = "";
                        thumb.className =
                            "h-6 w-6 shrink-0 rounded border border-gray-200 object-cover dark:border-gray-700";
                        item.appendChild(thumb);
                    }

                    const span = document.createElement("span");
                    span.className = "min-w-0 flex-1 truncate";
                    span.textContent = text;
                    item.appendChild(span);

                    if (isSelected) {
                        const check = document.createElement("span");
                        check.className = "shrink-0 text-xs text-brand-600";
                        check.textContent = "✓";
                        item.appendChild(check);
                    }

                    item.addEventListener("click", () => {
                        select.value = opt.value;
                        syncLabel();
                        trigger.classList.remove("border-error-500");
                        closeActivePanel();
                        select.dispatchEvent(new Event("change", { bubbles: true }));
                        select.dispatchEvent(new Event("input", { bubbles: true }));
                    });

                    list.appendChild(item);
                    visibleItems.push(item);
                });

                if (visibleItems.length === 0) {
                    const empty = document.createElement("div");
                    empty.className = "px-3 py-3 text-center text-xs text-gray-400";
                    empty.textContent = "No matching options";
                    list.appendChild(empty);
                }

                positionPanel();
            }

            renderOptions();
            positionPanel();
            searchInput.focus();

            searchInput.addEventListener("input", () => {
                renderOptions(searchInput.value);
            });

            searchInput.addEventListener("keydown", (e) => {
                if (e.key === "Escape") {
                    e.preventDefault();
                    closeActivePanel();
                    trigger.focus();
                } else if (e.key === "ArrowDown") {
                    e.preventDefault();
                    if (visibleItems.length > 0) {
                        highlightedIdx = (highlightedIdx + 1) % visibleItems.length;
                        visibleItems.forEach((el, i) =>
                            el.classList.toggle("bg-gray-100", i === highlightedIdx)
                        );
                        visibleItems[highlightedIdx].scrollIntoView({ block: "nearest" });
                    }
                } else if (e.key === "ArrowUp") {
                    e.preventDefault();
                    if (visibleItems.length > 0) {
                        highlightedIdx =
                            (highlightedIdx - 1 + visibleItems.length) % visibleItems.length;
                        visibleItems.forEach((el, i) =>
                            el.classList.toggle("bg-gray-100", i === highlightedIdx)
                        );
                        visibleItems[highlightedIdx].scrollIntoView({ block: "nearest" });
                    }
                } else if (e.key === "Enter") {
                    e.preventDefault();
                    if (highlightedIdx >= 0 && visibleItems[highlightedIdx]) {
                        visibleItems[highlightedIdx].click();
                    } else if (visibleItems.length === 1) {
                        visibleItems[0].click();
                    }
                }
            });

            const onDocClick = (e) => {
                if (!panel.contains(e.target) && !trigger.contains(e.target)) {
                    closeActivePanel();
                }
            };
            const onWinScroll = (e) => {
                if (panel.contains(e.target)) return;
                positionPanel();
            };

            document.addEventListener("mousedown", onDocClick);
            window.addEventListener("scroll", onWinScroll, true);
            window.addEventListener("resize", positionPanel);

            activePanel = panel;
            activeCloseFn = () => {
                document.removeEventListener("mousedown", onDocClick);
                window.removeEventListener("scroll", onWinScroll, true);
                window.removeEventListener("resize", positionPanel);
                panel.remove();
                activePanel = null;
                activeCloseFn = null;
            };
        }

        trigger.addEventListener("click", (e) => {
            e.preventDefault();
            e.stopPropagation();
            openDropdown();
        });

        select.addEventListener("change", syncLabel);
        select.addEventListener("invalid", () => {
            trigger.classList.add("border-error-500");
            trigger.focus();
        });

        // Observe option/disabled/visibility changes on the select
        const optObserver = new MutationObserver(syncLabel);
        optObserver.observe(select, { childList: true, attributes: true, attributeFilter: ["disabled", "class", "style"] });

        syncLabel();
        select._erpSelect2 = { syncLabel };
    });
}

export function observeSelectPickers() {
    if (window._erpSelect2Observer) return;
    window._erpSelect2Observer = new MutationObserver((mutations) => {
        let shouldScan = false;
        for (const m of mutations) {
            if (m.addedNodes.length > 0) {
                shouldScan = true;
                break;
            }
        }
        if (shouldScan) {
            initSelectPickers(document);
        }
    });
    window._erpSelect2Observer.observe(document.body, { childList: true, subtree: true });
}
