<script>
    (function () {
        var STORAGE_KEY = 'twinkle_theme_mode';
        var VALID = { light: true, dark: true, system: true };
        var mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;

        try {
            localStorage.removeItem('theme');
        } catch (e) {}

        function getMode() {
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

        function applyMode(mode, persist) {
            var nextMode = VALID[mode] ? mode : 'system';
            if (persist) {
                try {
                    localStorage.setItem(STORAGE_KEY, nextMode);
                } catch (e) {}
            }
            var isLight = resolveIsLight(nextMode);
            document.documentElement.classList.toggle('light-theme', isLight);
            document.documentElement.dataset.themeMode = nextMode;
            window.dispatchEvent(new CustomEvent('twinkle:theme-changed', {
                detail: { mode: nextMode, isLight: isLight }
            }));
            return nextMode;
        }

        applyMode(getMode(), false);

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
