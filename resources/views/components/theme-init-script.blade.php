<script>
    (function () {
        var STORAGE_KEY = 'twinkle_theme_mode';
        var VALID = { light: true, dark: true, system: true };
        var SERVER_MODE = @js(auth()->check() ? (auth()->user()->theme_mode ?? 'system') : null);
        var PREFS_URL = @js(auth()->check() ? route('preferences.ui.update') : null);
        var mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;

        try {
            localStorage.removeItem('theme');
        } catch (e) {}

        function getMode() {
            if (SERVER_MODE && VALID[SERVER_MODE]) {
                return SERVER_MODE;
            }
            try {
                var stored = localStorage.getItem(STORAGE_KEY);
                return stored && VALID[stored] ? stored : 'system';
            } catch (e) {
                return 'system';
            }
        }

        function resolveIsLight(mode) {
            if (mode === 'light') return true;
            if (mode === 'dark') return false;
            return Boolean(mediaQuery && mediaQuery.matches);
        }

        function persistServerMode(mode) {
            if (!PREFS_URL) return;
            try {
                var csrf = document.querySelector('meta[name="csrf-token"]');
                var token = csrf ? csrf.getAttribute('content') : '';
                fetch(PREFS_URL, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({ theme_mode: mode })
                }).catch(function () {});
            } catch (e) {}
        }

        function applyMode(mode, persist) {
            var nextMode = VALID[mode] ? mode : 'system';
            if (persist) {
                SERVER_MODE = PREFS_URL ? nextMode : SERVER_MODE;
                try {
                    localStorage.setItem(STORAGE_KEY, nextMode);
                } catch (e) {}
                persistServerMode(nextMode);
            }
            var isLight = resolveIsLight(nextMode);
            document.documentElement.classList.toggle('light-theme', isLight);
            document.documentElement.dataset.themeMode = nextMode;
            window.dispatchEvent(new CustomEvent('twinkle:theme-changed', {
                detail: { mode: nextMode, isLight: isLight }
            }));
            return nextMode;
        }

        var initialMode = getMode();
        if (SERVER_MODE && VALID[SERVER_MODE]) {
            try {
                localStorage.setItem(STORAGE_KEY, SERVER_MODE);
            } catch (e) {}
        }
        applyMode(initialMode, false);

        if (mediaQuery) {
            var onSystemChange = function () {
                if (getMode() === 'system') {
                    applyMode('system', false);
                }
            };
            if (mediaQuery.addEventListener) {
                mediaQuery.addEventListener('change', onSystemChange);
            } else if (mediaQuery.addListener) {
                mediaQuery.addListener(onSystemChange);
            }
        }

        window.twinkleTheme = {
            getMode: getMode,
            setMode: function (mode) { return applyMode(mode, true); },
            resolveIsLight: resolveIsLight
        };
    })();
</script>
