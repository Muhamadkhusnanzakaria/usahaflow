import Alpine from 'alpinejs';

const THEME_STORAGE_KEY = 'usahaflow.theme';
const THEME_ORDER = ['system', 'light', 'dark'];

const prefersDark = () => window.matchMedia('(prefers-color-scheme: dark)').matches;

const readStoredTheme = () => {
    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY);

        return THEME_ORDER.includes(stored) ? stored : 'system';
    } catch {
        return 'system';
    }
};

const applyTheme = (preference) => {
    const resolved = preference === 'system' ? (prefersDark() ? 'dark' : 'light') : preference;

    document.documentElement.classList.toggle('dark', resolved === 'dark');
    document.documentElement.dataset.theme = resolved;
    document.documentElement.dataset.themePreference = preference;
};

document.addEventListener('alpine:init', () => {
    Alpine.store('theme', {
        preference: readStoredTheme(),
        resolved: 'light',
        labels: {
            system: 'Sistem',
            light: 'Terang',
            dark: 'Gelap',
        },

        init() {
            this.preference = readStoredTheme();
            this.sync();

            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                if (this.preference === 'system') {
                    this.sync();
                }
            });
        },

        set(preference) {
            if (!THEME_ORDER.includes(preference)) {
                return;
            }

            this.preference = preference;

            try {
                window.localStorage.setItem(THEME_STORAGE_KEY, preference);
            } catch {
                // Storage can be unavailable (private mode); theme still applies for this session.
            }

            this.sync();
        },

        cycle() {
            const nextIndex = (THEME_ORDER.indexOf(this.preference) + 1) % THEME_ORDER.length;

            this.set(THEME_ORDER[nextIndex]);
        },

        sync() {
            this.resolved = this.preference === 'system' ? (prefersDark() ? 'dark' : 'light') : this.preference;

            applyTheme(this.preference);
        },
    });

    Alpine.store('ui', {
        sidebarOpen: false,

        openSidebar() {
            this.sidebarOpen = true;
        },

        closeSidebar() {
            this.sidebarOpen = false;
        },

        toggleSidebar() {
            this.sidebarOpen = !this.sidebarOpen;
        },
    });
});

window.Alpine = Alpine;

Alpine.start();
