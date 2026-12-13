document.addEventListener('DOMContentLoaded', () => {
    // 1. Bintang kelap-kelip di background
    const starField = document.getElementById('starField');
    if (starField && starField.children.length === 0) {
        const totalStars = 85;
        const sizes = [1, 1.5, 2, 2.5];
        const colors = ['#FFFFFF', '#C7D2E0', '#F0D79A'];
        for (let i = 0; i < totalStars; i++) {
            const star = document.createElement('span');
            const size = sizes[Math.floor(Math.random() * sizes.length)];
            const color = colors[Math.floor(Math.random() * colors.length)];
            star.className = 'sky-star';
            star.style.width = `${size}px`;
            star.style.height = `${size}px`;
            star.style.left = `${(1 + Math.random() * 98).toFixed(2)}%`;
            star.style.top = `${(2 + Math.random() * 96).toFixed(2)}%`;
            star.style.backgroundColor = color;
            star.style.boxShadow = size >= 2 ? '0 0 5px rgba(240, 215, 154, 0.35)' : 'none';
            star.style.animationDuration = `${(2.4 + Math.random() * 4.2).toFixed(2)}s`;
            star.style.animationDelay = `${(-Math.random() * 5).toFixed(2)}s`;
            starField.appendChild(star);
        }
    }

    // 2. Display Mode Toggle (Midnight Sky Dark / Daylight Paper Light)
    const moonIcon = document.getElementById('themeIconMoon');
    const sunIcon = document.getElementById('themeIconSun');
    const topbarMoon = document.getElementById('topbarThemeMoon');
    const topbarSun = document.getElementById('topbarThemeSun');
    const dropdownThemeToggle = document.getElementById('dropdownThemeToggle');
    const topbarThemeToggle = document.getElementById('topbarThemeToggle');

    function syncThemeIcons() {
        const isLight = document.documentElement.classList.contains('light-theme');
        moonIcon?.classList.toggle('hidden', isLight);
        sunIcon?.classList.toggle('hidden', !isLight);
        topbarMoon?.classList.toggle('hidden', isLight);
        topbarSun?.classList.toggle('hidden', !isLight);
    }

    function toggleDisplayMode(e) {
        e.stopPropagation();
        const isLight = !document.documentElement.classList.contains('light-theme');
        document.documentElement.classList.toggle('light-theme', isLight);
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
        syncThemeIcons();
    }

    syncThemeIcons();

    dropdownThemeToggle?.addEventListener('click', toggleDisplayMode);
    topbarThemeToggle?.addEventListener('click', toggleDisplayMode);

    // 3. Dropdown Notifications & Profile (stopImmediatePropagation agar tidak bentrok)
    const notifBtn = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const profileMenuBtn = document.getElementById('profileMenuBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    notifBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        profileDropdown?.classList.add('hidden');
        notifDropdown?.classList.toggle('hidden');
    });

    profileMenuBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.toggle('hidden');
    });

    notifDropdown?.addEventListener('click', (e) => {
        e.stopPropagation();
    });

    profileDropdown?.addEventListener('click', (e) => {
        e.stopPropagation();
    });

    document.addEventListener('click', () => {
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.add('hidden');
    });

    // 4. Mobile Sidebar
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    const closeMobileSidebarBtn = document.getElementById('closeMobileSidebarBtn');
    const mobileSidebarBackdrop = document.getElementById('mobileSidebarBackdrop');
    const homeSidebar = document.getElementById('homeSidebar');

    function openSidebar() {
        homeSidebar?.classList.remove('-translate-x-full');
        homeSidebar?.classList.add('translate-x-0');
        mobileSidebarBackdrop?.classList.remove('hidden');
    }

    function closeSidebar() {
        if (window.innerWidth < 1024) {
            homeSidebar?.classList.add('-translate-x-full');
            homeSidebar?.classList.remove('translate-x-0');
        }
        mobileSidebarBackdrop?.classList.add('hidden');
    }

    mobileSidebarToggle?.addEventListener('click', openSidebar);
    closeMobileSidebarBtn?.addEventListener('click', closeSidebar);
    mobileSidebarBackdrop?.addEventListener('click', closeSidebar);

    // 4b. Desktop Collapsible Sidebar
    const desktopSidebarToggle = document.getElementById('desktopSidebarToggle');

    function syncDesktopSidebarAria() {
        const isCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
        desktopSidebarToggle?.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
    }

    syncDesktopSidebarAria();

    desktopSidebarToggle?.addEventListener('click', () => {
        const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebarCollapsed', isCollapsed ? 'true' : 'false');
        syncDesktopSidebarAria();
    });

    // 5. Carousel Lightbox perbesar gambar saat diklik
    const imageLightboxModal = document.getElementById('imageLightboxModal');
    const imageLightboxImg = document.getElementById('imageLightboxImg');
    const closeImageLightboxBtn = document.getElementById('closeImageLightboxBtn');
    const imageLightboxPrev = document.getElementById('imageLightboxPrev');
    const imageLightboxNext = document.getElementById('imageLightboxNext');
    const imageLightboxCounter = document.getElementById('imageLightboxCounter');
    const imageLightboxDots = document.getElementById('imageLightboxDots');

    let lightboxItems = [];
    let lightboxIndex = 0;
    let lightboxRequestSeq = 0;

    function renderLightbox() {
        if (!imageLightboxModal || !imageLightboxImg || lightboxItems.length === 0) return;

        const current = lightboxItems[lightboxIndex] || lightboxItems[0];
        imageLightboxImg.src = current.url;
        imageLightboxImg.alt = current.alt || 'Enlarged preview';

        const isMulti = lightboxItems.length > 1;
        imageLightboxPrev?.classList.toggle('hidden', !isMulti);
        imageLightboxNext?.classList.toggle('hidden', !isMulti);

        if (imageLightboxCounter) {
            imageLightboxCounter.textContent = `${lightboxIndex + 1} / ${lightboxItems.length}`;
            imageLightboxCounter.classList.toggle('hidden', !isMulti);
        }

        if (imageLightboxDots) {
            imageLightboxDots.replaceChildren();
            imageLightboxDots.classList.toggle('hidden', !isMulti);
            imageLightboxDots.classList.toggle('flex', isMulti);

            if (isMulti) {
                lightboxItems.forEach((_, idx) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.setAttribute('aria-label', `Go to image ${idx + 1}`);
                    dot.className = idx === lightboxIndex
                        ? 'h-1.5 w-4 rounded-full bg-accent transition-all cursor-pointer'
                        : 'h-1.5 w-1.5 rounded-full bg-ink-muted/50 hover:bg-ink-strong transition-all cursor-pointer';
                    dot.addEventListener('click', (e) => {
                        e.stopPropagation();
                        lightboxIndex = idx;
                        renderLightbox();
                    });
                    imageLightboxDots.appendChild(dot);
                });
            }
        }
    }

    function openLightboxGallery(items, startIndex = 0) {
        if (!Array.isArray(items) || items.length === 0 || !imageLightboxModal || !imageLightboxImg) return;
        lightboxItems = items;
        lightboxIndex = Math.max(0, Math.min(startIndex, items.length - 1));
        imageLightboxModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        renderLightbox();
    }

    function closeLightbox() {
        lightboxRequestSeq += 1;
        lightboxItems = [];
        lightboxIndex = 0;
        imageLightboxModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (imageLightboxImg) imageLightboxImg.removeAttribute('src');
    }

    function stepLightbox(delta) {
        if (lightboxItems.length <= 1) return;
        lightboxIndex = (lightboxIndex + delta + lightboxItems.length) % lightboxItems.length;
        renderLightbox();
    }

    document.addEventListener('click', async (e) => {
        const galleryTrigger = e.target.closest('[data-lightbox-trigger]');
        if (galleryTrigger) {
            e.preventDefault();
            e.stopPropagation();
            const container = galleryTrigger.closest('[data-lightbox-images]');
            const raw = container?.getAttribute('data-lightbox-images');
            const idx = Number(galleryTrigger.getAttribute('data-lightbox-index') || 0);
            if (raw) {
                try {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        openLightboxGallery(parsed, idx);
                        return;
                    }
                } catch {
                    // Fallback to single image below
                }
            }
        }

        const endpointTrigger = e.target.closest('[data-lightbox-endpoint]');
        if (endpointTrigger) {
            e.preventDefault();
            e.stopPropagation();
            const endpoint = endpointTrigger.getAttribute('data-lightbox-endpoint');
            const preview = endpointTrigger.getAttribute('data-lightbox-preview');
            const alt = endpointTrigger.getAttribute('data-lightbox-alt') || 'Image preview';

            if (preview) {
                openLightboxGallery([{ url: preview, alt }], 0);
            }

            if (endpoint) {
                const seq = ++lightboxRequestSeq;
                try {
                    const res = await fetch(endpoint, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok || seq !== lightboxRequestSeq) return;
                    const data = await res.json();
                    if (seq !== lightboxRequestSeq) return;
                    if (Array.isArray(data.images) && data.images.length > 0) {
                        lightboxItems = data.images.map((item) => ({
                            url: item.url,
                            alt: item.alt || data.title || alt,
                        }));
                        lightboxIndex = 0;
                        renderLightbox();
                    }
                } catch {
                    // Keep preview image visible if network fails
                }
            }
            return;
        }

        const clickedImg = e.target.closest('img.post-photo, article img[alt="Post media"], #profilePageAvatar, #modalAvatarPreview');
        if (clickedImg && clickedImg.getAttribute('src')) {
            e.stopPropagation();
            openLightboxGallery([{ url: clickedImg.getAttribute('src'), alt: clickedImg.getAttribute('alt') || 'Image preview' }], 0);
        }
    });

    imageLightboxPrev?.addEventListener('click', (e) => {
        e.stopPropagation();
        stepLightbox(-1);
    });

    imageLightboxNext?.addEventListener('click', (e) => {
        e.stopPropagation();
        stepLightbox(1);
    });

    closeImageLightboxBtn?.addEventListener('click', closeLightbox);

    imageLightboxModal?.addEventListener('click', (e) => {
        if (e.target === imageLightboxModal || e.target.parentElement === imageLightboxModal) {
            closeLightbox();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (!imageLightboxModal || imageLightboxModal.classList.contains('hidden')) return;
        if (e.key === 'Escape') {
            closeLightbox();
        } else if (e.key === 'ArrowLeft') {
            stepLightbox(-1);
        } else if (e.key === 'ArrowRight') {
            stepLightbox(1);
        }
    });

    // 8. Lightweight 60s visibility-aware notification polling
    const notifSummaryUrl = notifBtn?.getAttribute('data-summary-url');
    const notifBadge = document.getElementById('notifBadge');
    const notifItemsEl = document.getElementById('notifItems');
    const notifListEmptyEl = document.getElementById('notifListEmpty');

    function categoryBadgeMeta(category) {
        switch (category) {
            case 'security':
                return { label: 'Security', cls: 'badge-role-rose bg-rose-500/15 text-rose-300 border-rose-400/40' };
            case 'mod_queue':
                return { label: 'Mod Queue', cls: 'badge-role-indigo bg-indigo-500/15 text-indigo-300 border-indigo-400/40' };
            case 'social':
                return { label: 'Social', cls: 'badge-role-sky bg-sky-500/15 text-sky-300 border-sky-400/40' };
            default:
                return { label: 'Community', cls: 'bg-accent/15 text-accent border-accent/40' };
        }
    }

    function renderNotificationSummary(payload) {
        if (!payload || typeof payload.unread_count !== 'number') return;

        if (notifBadge) {
            if (payload.unread_count > 0) {
                notifBadge.textContent = payload.unread_count > 99 ? '99+' : String(payload.unread_count);
                notifBadge.classList.remove('hidden');
            } else {
                notifBadge.classList.add('hidden');
            }
        }

        if (!notifItemsEl || !Array.isArray(payload.items)) return;

        notifItemsEl.replaceChildren();
        if (payload.items.length === 0) {
            notifListEmptyEl?.classList.remove('hidden');
            return;
        }
        notifListEmptyEl?.classList.add('hidden');

        for (const item of payload.items) {
            const link = document.createElement('a');
            link.href = item.open_url || '/notifications';
            link.className = 'block p-2.5 rounded-lg nav-hover-gold transition-colors' +
                (item.read ? '' : ' bg-surface-alt border border-hairline/25');

            const topRow = document.createElement('div');
            topRow.className = 'flex items-center justify-between gap-2 mb-0.5';

            const meta = categoryBadgeMeta(item.category);
            const pill = document.createElement('span');
            pill.className = 'px-1.5 py-0.5 text-[9px] font-semibold uppercase rounded border ' + meta.cls;
            pill.textContent = meta.label;

            const timeWrap = document.createElement('span');
            timeWrap.className = 'font-mono text-[10px] text-ink-muted flex items-center gap-1';
            timeWrap.textContent = item.created_at_human || '';

            if (!item.read) {
                const dot = document.createElement('span');
                dot.className = 'w-1.5 h-1.5 rounded-full bg-accent inline-block';
                timeWrap.appendChild(dot);
            }

            topRow.appendChild(pill);
            topRow.appendChild(timeWrap);

            const titleEl = document.createElement('p');
            titleEl.className = 'font-semibold text-ink-strong leading-snug';
            titleEl.textContent = item.title || 'Notification';

            link.appendChild(topRow);
            link.appendChild(titleEl);

            if (item.body) {
                const bodyEl = document.createElement('p');
                bodyEl.className = 'text-ink-muted text-[11px] line-clamp-2 mt-0.5';
                bodyEl.textContent = item.body;
                link.appendChild(bodyEl);
            }

            notifItemsEl.appendChild(link);
        }
    }

    async function pollNotifications() {
        if (!notifSummaryUrl || document.visibilityState !== 'visible') return;
        try {
            const res = await fetch(notifSummaryUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            renderNotificationSummary(data);
        } catch {
            // Silently ignore transient network errors
        }
    }

    if (notifSummaryUrl) {
        setInterval(pollNotifications, 60000);
    }
});