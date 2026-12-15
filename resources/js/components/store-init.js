export function registerLayoutStores(Alpine) {
    if (localStorage.getItem('dir') === 'rtl') {
        document.documentElement.setAttribute('dir', 'rtl');
    }

    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    document.addEventListener('alpine:init', () => {
        Alpine.store('theme', {
            init() {
                const stored = localStorage.getItem('theme');
                const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                this.theme = stored || systemTheme;
                this.updateTheme();
            },
            theme: 'light',
            toggle() {
                this.theme = this.theme === 'light' ? 'dark' : 'light';
                localStorage.setItem('theme', this.theme);
                this.updateTheme();
            },
            updateTheme() {
                const html = document.documentElement;
                if (this.theme === 'dark') {
                    html.classList.add('dark');
                } else {
                    html.classList.remove('dark');
                }
            },
        });

        Alpine.store('sidebar', {
            isExpanded: window.innerWidth >= 1280,
            isMobileOpen: false,
            isHovered: false,
            toggleExpanded() {
                this.isExpanded = !this.isExpanded;
                this.isMobileOpen = false;
            },
            toggleMobileOpen() {
                this.isMobileOpen = !this.isMobileOpen;
            },
            setMobileOpen(val) {
                this.isMobileOpen = val;
            },
            setHovered(val) {
                if (window.innerWidth >= 1280 && !this.isExpanded) {
                    this.isHovered = val;
                }
            },
        });
    });
}
