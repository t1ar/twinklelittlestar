const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const SHORT_DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

function parseIso(iso) {
    if (!iso) {
        return null;
    }
    const date = new Date(iso);
    return Number.isNaN(date.getTime()) ? null : date;
}

export function formatLocalDate(iso, fallback = '') {
    const date = parseIso(iso);
    if (!date) {
        return fallback;
    }
    return `${SHORT_MONTHS[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()}`;
}

export function formatLocalDateTime(iso, fallback = '') {
    const date = parseIso(iso);
    if (!date) {
        return fallback;
    }
    const hh = String(date.getHours()).padStart(2, '0');
    const mm = String(date.getMinutes()).padStart(2, '0');
    return `${SHORT_MONTHS[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()} ${hh}:${mm}`;
}

export function formatLocalDayDateTime(iso, fallback = '') {
    const date = parseIso(iso);
    if (!date) {
        return fallback;
    }
    const day = SHORT_DAYS[date.getDay()];
    return `${day}, ${formatLocalDateTime(iso, fallback)}`;
}

export function hydrateLocalTimes(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') {
        return;
    }

    for (const el of root.querySelectorAll('[data-local-time]')) {
        const iso = el.dataset.localTime;
        const format = el.dataset.localFormat || 'datetime';
        const prefix = el.dataset.localPrefix || '';

        let formatted = '';
        if (format === 'date') {
            formatted = formatLocalDate(iso, '');
        } else if (format === 'day-datetime') {
            formatted = formatLocalDayDateTime(iso, '');
        } else {
            formatted = formatLocalDateTime(iso, '');
        }

        if (formatted) {
            el.textContent = `${prefix}${formatted}`;
        }
    }

    for (const el of root.querySelectorAll('[data-local-title]')) {
        const iso = el.dataset.localTitle;
        const prefix = el.dataset.localTitlePrefix || '';
        const formatted = formatLocalDateTime(iso, '');
        if (formatted) {
            el.setAttribute('title', `${prefix}${formatted}`);
        }
    }
}
