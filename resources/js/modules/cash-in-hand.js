// Cash In-hand list: "Give cash" modal, optionally pre-filled with a holder's user and site.
export function registerCashInHand(Alpine) {
    Alpine.data("cashInHandPage", () => ({
        modalOpen: false,

        init() {
            this.modalOpen = this.$el.dataset.openOnLoad === "1";
        },

        openModal(userId, siteId) {
            this.modalOpen = true;
            this.$nextTick(() => {
                if (userId !== "" && this.$refs.user) this.$refs.user.value = String(userId);
                if (siteId !== "" && this.$refs.site) this.$refs.site.value = String(siteId);
                this.$refs.user?.dispatchEvent(new Event("change", { bubbles: true }));
                this.$refs.site?.dispatchEvent(new Event("change", { bubbles: true }));
            });
        },
    }));
}
