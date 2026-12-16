export function initImageLightbox() {
    const modal = document.querySelector("[data-image-lightbox]");
    if (!modal || modal.dataset.lbBound === "1") return;
    modal.dataset.lbBound = "1";

    const titleEl = modal.querySelector("[data-lb-title]");
    const imgEl = modal.querySelector("[data-lb-img]");
    const closeBtns = modal.querySelectorAll("[data-lb-close]");

    const open = (src, title) => {
        if (!src || !imgEl) return;
        imgEl.src = src;
        imgEl.alt = title || "Product Image";
        if (titleEl) {
            titleEl.textContent = title || "Image Preview";
        }
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        document.body.classList.add("overflow-hidden");
    };

    const close = () => {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.classList.remove("overflow-hidden");
        if (imgEl) {
            imgEl.src = "";
        }
    };

    document.querySelectorAll("[data-lightbox-src]").forEach((trigger) => {
        trigger.addEventListener("click", () => {
            open(trigger.dataset.lightboxSrc, trigger.dataset.lightboxTitle);
        });
    });

    closeBtns.forEach((btn) => btn.addEventListener("click", close));

    modal.addEventListener("click", (e) => {
        if (e.target === modal) {
            close();
        }
    });

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !modal.classList.contains("hidden")) {
            close();
        }
    });
}
