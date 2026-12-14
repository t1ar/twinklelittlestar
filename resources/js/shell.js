import { initMediaCropper } from './media-cropper';
import { formatLocalDate } from './local-time';

document.addEventListener('DOMContentLoaded', () => {
    initMediaCropper();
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

    // 2. Display Mode (Follow Device / Dark / Light) & Profile Modal
    const themeIconSystem = document.getElementById('themeIconSystem');
    const themeIconMoon = document.getElementById('themeIconMoon');
    const themeIconSun = document.getElementById('themeIconSun');
    const dropdownThemeLabel = document.getElementById('dropdownThemeLabel');
    const dropdownThemeToggle = document.getElementById('dropdownThemeToggle');
    const themeModal = document.getElementById('themeModal');
    const closeThemeModalBtn = document.getElementById('closeThemeModalBtn');
    const themeOptionBtns = document.querySelectorAll('[data-theme-option]');

    function getThemeMode() {
        if (window.twinkleTheme && typeof window.twinkleTheme.getMode === 'function') {
            return window.twinkleTheme.getMode();
        }
        const stored = localStorage.getItem('twinkle_theme_mode');
        return ['light', 'dark', 'system'].includes(stored) ? stored : 'system';
    }

    function syncThemeUI() {
        const mode = getThemeMode();

        themeIconSystem?.classList.toggle('hidden', mode !== 'system');
        themeIconMoon?.classList.toggle('hidden', mode !== 'dark');
        themeIconSun?.classList.toggle('hidden', mode !== 'light');

        if (dropdownThemeLabel) {
            dropdownThemeLabel.textContent = mode === 'dark' ? 'Dark' : (mode === 'light' ? 'Light' : 'Device');
        }

        themeOptionBtns.forEach((btn) => {
            const isSelected = btn.getAttribute('data-theme-option') === mode;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            btn.classList.toggle('border-accent', isSelected);
            btn.classList.toggle('bg-accent/10', isSelected);
            btn.classList.toggle('border-hairline/20', !isSelected);
            btn.classList.toggle('bg-surface-alt', !isSelected);
            btn.querySelector('[data-theme-check]')?.classList.toggle('hidden', !isSelected);
        });
    }

    function openThemeModal(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('profileDropdown')?.classList.add('hidden');
        syncThemeUI();
        themeModal?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeThemeModal() {
        themeModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    syncThemeUI();

    dropdownThemeToggle?.addEventListener('click', openThemeModal);
    closeThemeModalBtn?.addEventListener('click', closeThemeModal);

    themeModal?.addEventListener('click', (e) => {
        if (e.target === themeModal) {
            closeThemeModal();
        }
    });

    themeOptionBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextMode = btn.getAttribute('data-theme-option');
            if (window.twinkleTheme && typeof window.twinkleTheme.setMode === 'function') {
                window.twinkleTheme.setMode(nextMode);
            }
            syncThemeUI();
        });
    });

    window.addEventListener('twinkle:theme-changed', syncThemeUI);
    window.addEventListener('storage', (e) => {
        if (e.key === 'twinkle_theme_mode' && window.twinkleTheme) {
            const mode = getThemeMode();
            const isLight = window.twinkleTheme.resolveIsLight(mode);
            document.documentElement.classList.toggle('light-theme', isLight);
            document.documentElement.dataset.themeMode = mode;
            window.dispatchEvent(new CustomEvent('twinkle:theme-changed', {
                detail: { mode, isLight },
            }));
            syncThemeUI();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && themeModal && !themeModal.classList.contains('hidden')) {
            closeThemeModal();
        }
    });

    // 3. Dropdown Create, Notifications & Profile (stopImmediatePropagation agar tidak bentrok)
    const createMenuBtn = document.getElementById('createMenuBtn');
    const createDropdown = document.getElementById('createDropdown');
    const notifBtn = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const profileMenuBtn = document.getElementById('profileMenuBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    createMenuBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.add('hidden');
        const willOpen = createDropdown?.classList.contains('hidden');
        createDropdown?.classList.toggle('hidden');
        createMenuBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });

    notifBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        createDropdown?.classList.add('hidden');
        createMenuBtn?.setAttribute('aria-expanded', 'false');
        profileDropdown?.classList.add('hidden');
        notifDropdown?.classList.toggle('hidden');
    });

    profileMenuBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        createDropdown?.classList.add('hidden');
        createMenuBtn?.setAttribute('aria-expanded', 'false');
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.toggle('hidden');
    });

    createDropdown?.addEventListener('click', (e) => {
        e.stopPropagation();
    });

    notifDropdown?.addEventListener('click', (e) => {
        e.stopPropagation();
    });

    profileDropdown?.addEventListener('click', (e) => {
        e.stopPropagation();
    });

    document.addEventListener('click', () => {
        createDropdown?.classList.add('hidden');
        createMenuBtn?.setAttribute('aria-expanded', 'false');
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.add('hidden');
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            createDropdown?.classList.add('hidden');
            createMenuBtn?.setAttribute('aria-expanded', 'false');
        }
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

    // 9. Community & User Hover Preview Cards (Desktop fine-pointer only)
    const hoverCard = document.getElementById('hoverCard');
    const canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (hoverCard && canHover) {
        const hoverCache = new Map();
        let openTimer = null;
        let closeTimer = null;
        let activeKey = null;
        let activeTrigger = null;

        function clearTimers() {
            if (openTimer) {
                clearTimeout(openTimer);
                openTimer = null;
            }
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }
        }

        function hideHoverCard() {
            clearTimers();
            activeKey = null;
            activeTrigger = null;
            hoverCard.classList.add('hidden');
            hoverCard.setAttribute('aria-hidden', 'true');
        }

        function scheduleClose() {
            if (closeTimer) clearTimeout(closeTimer);
            closeTimer = setTimeout(hideHoverCard, 220);
        }

        function positionHoverCard(trigger) {
            const rect = trigger.getBoundingClientRect();
            const cardWidth = 320;
            const pad = 12;
            const gap = 8;

            hoverCard.style.left = '-9999px';
            hoverCard.style.top = '-9999px';
            hoverCard.classList.remove('hidden');
            hoverCard.setAttribute('aria-hidden', 'false');

            const measuredHeight = hoverCard.offsetHeight || 260;
            let left = rect.left;
            if (left + cardWidth > window.innerWidth - pad) {
                left = window.innerWidth - cardWidth - pad;
            }
            if (left < pad) left = pad;

            let top = rect.bottom + gap;
            if (top + measuredHeight > window.innerHeight - pad && rect.top - measuredHeight - gap >= pad) {
                top = rect.top - measuredHeight - gap;
            }

            hoverCard.style.left = `${Math.round(left)}px`;
            hoverCard.style.top = `${Math.round(top)}px`;
        }

        function makeBannerAndAvatar(bannerUrl, avatarUrl, initials, isCommunity) {
            const banner = document.createElement('div');
            banner.className = 'h-20 w-full bg-gradient-to-br from-surface-alt via-canvas to-accent/20 overflow-hidden';
            if (bannerUrl) {
                const img = document.createElement('img');
                img.src = bannerUrl;
                img.alt = '';
                img.className = 'w-full h-full object-cover';
                banner.appendChild(img);
            }

            const avatarWrap = document.createElement('div');
            avatarWrap.className = isCommunity
                ? '-mt-7 w-14 h-14 rounded-xl ring-4 ring-surface bg-surface overflow-hidden flex items-center justify-center font-bold text-accent text-lg border border-accent/35 shrink-0'
                : '-mt-7 w-14 h-14 rounded-full ring-4 ring-surface bg-surface overflow-hidden flex items-center justify-center font-bold text-accent text-lg border border-accent/35 shrink-0';

            if (avatarUrl) {
                const img = document.createElement('img');
                img.src = avatarUrl;
                img.alt = '';
                img.className = 'w-full h-full object-cover';
                avatarWrap.appendChild(img);
            } else {
                const span = document.createElement('span');
                span.textContent = initials || 'T';
                avatarWrap.appendChild(span);
            }

            return { banner, avatarWrap };
        }

        function renderCommunityHover(data, cacheKey) {
            hoverCard.replaceChildren();
            const { banner, avatarWrap } = makeBannerAndAvatar(data.banner_url, data.avatar_url, data.initials, true);
            hoverCard.appendChild(banner);

            const body = document.createElement('div');
            body.className = 'p-4 space-y-3';

            const topRow = document.createElement('div');
            topRow.className = 'flex items-end justify-between gap-2';
            topRow.appendChild(avatarWrap);

            const badge = document.createElement('span');
            badge.className = data.visibility === 'private'
                ? 'badge-role-purple px-2 py-0.5 text-[10px] font-bold uppercase rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40'
                : 'px-2 py-0.5 text-[10px] font-semibold uppercase rounded-full bg-accent/15 text-accent border border-accent/35';
            badge.textContent = data.visibility === 'private' ? 'Private' : 'Public';
            topRow.appendChild(badge);
            body.appendChild(topRow);

            const titleLink = document.createElement('a');
            titleLink.href = data.url;
            titleLink.className = 'block font-bold text-sm text-ink-strong hover:text-accent transition-colors truncate';
            titleLink.textContent = `t/${data.name}`;
            body.appendChild(titleLink);

            if (data.description) {
                const desc = document.createElement('p');
                desc.className = 'text-xs text-ink leading-relaxed line-clamp-2';
                desc.textContent = data.description;
                body.appendChild(desc);
            }

            const stats = document.createElement('div');
            stats.className = 'border-y border-hairline/15 py-2.5 grid grid-cols-2 gap-3 text-xs';

            const membersBox = document.createElement('div');
            const membersVal = document.createElement('div');
            membersVal.className = 'font-mono font-bold text-ink-strong tabular-nums';
            membersVal.textContent = String(data.members_count ?? 0);
            const membersLabel = document.createElement('div');
            membersLabel.className = 'text-[11px] text-ink-muted';
            membersLabel.textContent = 'Members';
            membersBox.append(membersVal, membersLabel);

            const onlineBox = document.createElement('div');
            const onlineRow = document.createElement('div');
            onlineRow.className = 'flex items-center gap-1.5 font-mono font-bold text-ink-strong tabular-nums';
            const dot = document.createElement('span');
            dot.className = 'w-2 h-2 rounded-full bg-emerald-400 inline-block shrink-0';
            const onlineVal = document.createElement('span');
            onlineVal.textContent = String(data.online_count ?? 0);
            onlineRow.append(dot, onlineVal);
            const onlineLabel = document.createElement('div');
            onlineLabel.className = 'text-[11px] text-ink-muted';
            onlineLabel.textContent = 'Online';
            onlineBox.append(onlineRow, onlineLabel);

            stats.append(membersBox, onlineBox);
            body.appendChild(stats);

            const actions = document.createElement('div');
            actions.className = 'flex items-center gap-2';

            if (!data.is_authenticated) {
                const loginBtn = document.createElement('a');
                loginBtn.href = data.login_url;
                loginBtn.className = 'flex-1 text-center px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow';
                loginBtn.textContent = 'Join';
                actions.appendChild(loginBtn);
            } else if (data.is_creator) {
                const tag = document.createElement('span');
                tag.className = 'flex-1 text-center px-3 py-1.5 rounded-lg bg-accent/15 text-accent border border-accent/35 text-xs font-bold';
                tag.textContent = 'Creator';
                actions.appendChild(tag);
            } else if (data.is_banned) {
                const tag = document.createElement('span');
                tag.className = 'flex-1 text-center px-3 py-1.5 rounded-lg bg-danger/10 text-danger border border-danger/35 text-xs font-semibold';
                tag.textContent = 'Banned';
                actions.appendChild(tag);
            } else if (data.is_pending) {
                const tag = document.createElement('span');
                tag.className = 'flex-1 text-center px-3 py-1.5 rounded-lg bg-accent/15 text-accent border border-accent/35 text-xs font-medium';
                tag.textContent = 'Request pending';
                actions.appendChild(tag);
            } else {
                const joinBtn = document.createElement('button');
                joinBtn.type = 'button';
                joinBtn.className = data.is_member
                    ? 'flex-1 px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold transition-colors cursor-pointer'
                    : 'flex-1 px-3 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer';
                joinBtn.textContent = data.is_member
                    ? 'Joined · Leave'
                    : (data.visibility === 'private' ? 'Request to join' : 'Join');

                joinBtn.addEventListener('click', async () => {
                    joinBtn.disabled = true;
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const isLeaving = Boolean(data.is_member);
                    try {
                        const res = await fetch(isLeaving ? data.leave_url : data.join_url, {
                            method: isLeaving ? 'DELETE' : 'POST',
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                        });
                        if (!res.ok) return;
                        const result = await res.json();
                        data.is_member = Boolean(result.is_member);
                        data.is_pending = Boolean(result.is_pending);
                        if (typeof result.members_count === 'number') {
                            data.members_count = result.members_count;
                        }
                        hoverCache.set(cacheKey, data);
                        renderCommunityHover(data, cacheKey);
                    } finally {
                        joinBtn.disabled = false;
                    }
                });
                actions.appendChild(joinBtn);
            }

            const visitLink = document.createElement('a');
            visitLink.href = data.url;
            visitLink.className = 'px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-ink text-xs font-medium nav-hover-gold transition-colors';
            visitLink.textContent = 'Open';
            actions.appendChild(visitLink);

            body.appendChild(actions);
            hoverCard.appendChild(body);
        }

        function renderUserHover(data) {
            hoverCard.replaceChildren();
            const { banner, avatarWrap } = makeBannerAndAvatar(data.banner_url, data.avatar_url, data.initials, false);
            hoverCard.appendChild(banner);

            const body = document.createElement('div');
            body.className = 'p-4 space-y-3';

            body.appendChild(avatarWrap);

            const nameWrap = document.createElement('div');
            const nameRow = document.createElement('div');
            nameRow.className = 'flex flex-wrap items-center gap-1.5 min-w-0';

            const nameLink = document.createElement('a');
            nameLink.href = data.url;
            nameLink.className = 'font-bold text-sm text-ink-strong hover:text-accent transition-colors truncate';
            nameLink.textContent = data.name;
            nameRow.appendChild(nameLink);

            if (data.is_developer) {
                const devBadge = document.createElement('span');
                devBadge.title = 'Developer';
                devBadge.className = 'badge-role-dev inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-400/50 shrink-0';

                const svgNS = 'http://www.w3.org/2000/svg';
                const icon = document.createElementNS(svgNS, 'svg');
                icon.setAttribute('class', 'w-3 h-3 shrink-0');
                icon.setAttribute('fill', 'none');
                icon.setAttribute('stroke', 'currentColor');
                icon.setAttribute('stroke-width', '2.2');
                icon.setAttribute('viewBox', '0 0 24 24');
                icon.setAttribute('aria-hidden', 'true');

                const path = document.createElementNS(svgNS, 'path');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('d', 'M6 7l5 5-5 5M12 17h6');
                icon.appendChild(path);

                const label = document.createElement('span');
                label.textContent = 'DEV';
                devBadge.append(icon, label);
                nameRow.appendChild(devBadge);
            }

            const handle = document.createElement('div');
            handle.className = 'font-mono text-[11px] text-ink-muted truncate';
            handle.textContent = `u/${String(data.username || '').replace(/^(?:u\/|@)+/i, '')}`;
            nameWrap.append(nameRow, handle);
            body.appendChild(nameWrap);

            if (data.bio) {
                const bio = document.createElement('p');
                bio.className = 'text-xs text-ink leading-relaxed line-clamp-2';
                bio.textContent = data.bio;
                body.appendChild(bio);
            }

            if (data.joined_date || data.joined_at_iso) {
                const cake = document.createElement('div');
                cake.className = 'text-[11px] text-ink-muted flex items-center gap-1.5';
                const label = document.createElement('span');
                const formattedJoin = formatLocalDate(data.joined_at_iso, data.joined_date || '');
                label.textContent = `Cake Day: ${formattedJoin}`;
                cake.appendChild(label);
                body.appendChild(cake);
            }

            const stats = document.createElement('div');
            stats.className = 'border-y border-hairline/15 py-2.5 grid grid-cols-2 gap-3 text-xs';

            const postsBox = document.createElement('div');
            const postsVal = document.createElement('div');
            postsVal.className = 'font-mono font-bold text-ink-strong tabular-nums';
            postsVal.textContent = String(data.posts_count ?? 0);
            const postsLabel = document.createElement('div');
            postsLabel.className = 'text-[11px] text-ink-muted';
            postsLabel.textContent = 'Posts';
            postsBox.append(postsVal, postsLabel);

            const karmaBox = document.createElement('div');
            const karmaVal = document.createElement('div');
            karmaVal.className = 'font-mono font-bold text-ink-strong tabular-nums';
            karmaVal.textContent = String(data.karma ?? 0);
            const karmaLabel = document.createElement('div');
            karmaLabel.className = 'text-[11px] text-ink-muted';
            karmaLabel.textContent = 'Karma';
            karmaBox.append(karmaVal, karmaLabel);

            stats.append(postsBox, karmaBox);
            body.appendChild(stats);

            const profileLink = document.createElement('a');
            profileLink.href = data.url;
            profileLink.className = 'block w-full text-center px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-accent text-xs font-semibold nav-hover-gold transition-colors';
            profileLink.textContent = 'View Profile';
            body.appendChild(profileLink);

            hoverCard.appendChild(body);
        }

        async function showHoverFor(trigger) {
            const communitySlug = trigger.getAttribute('data-hover-community');
            const username = trigger.getAttribute('data-hover-user');
            const isCommunity = Boolean(communitySlug);
            const key = isCommunity ? `community:${communitySlug}` : `user:${username}`;
            const endpoint = isCommunity
                ? `/hover/community/${encodeURIComponent(communitySlug)}`
                : `/hover/user/${encodeURIComponent(username)}`;

            activeKey = key;
            activeTrigger = trigger;

            let data = hoverCache.get(key);
            if (!data) {
                try {
                    const res = await fetch(endpoint, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    data = await res.json();
                    hoverCache.set(key, data);
                } catch {
                    return;
                }
            }

            if (activeKey !== key || activeTrigger !== trigger) return;

            if (isCommunity) {
                renderCommunityHover(data, key);
            } else {
                renderUserHover(data);
            }
            positionHoverCard(trigger);
        }

        document.addEventListener('mouseover', (e) => {
            const trigger = e.target.closest('[data-hover-community], [data-hover-user]');
            if (!trigger) return;
            if (trigger.contains(e.relatedTarget)) return;

            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }
            if (openTimer) clearTimeout(openTimer);

            openTimer = setTimeout(() => {
                showHoverFor(trigger);
            }, 260);
        });

        document.addEventListener('mouseout', (e) => {
            const trigger = e.target.closest('[data-hover-community], [data-hover-user]');
            if (!trigger) return;
            if (trigger.contains(e.relatedTarget)) return;
            if (e.relatedTarget && hoverCard.contains(e.relatedTarget)) return;

            if (openTimer) {
                clearTimeout(openTimer);
                openTimer = null;
            }
            scheduleClose();
        });

        hoverCard.addEventListener('mouseenter', () => {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }
        });

        hoverCard.addEventListener('mouseleave', (e) => {
            if (activeTrigger && activeTrigger.contains(e.relatedTarget)) return;
            scheduleClose();
        });
    }

    // ------------------------------------------------------------------
    // Global Fuzzy Search (Desktop + Mobile)
    // ------------------------------------------------------------------
    initGlobalSearch();

    function initGlobalSearch() {
        const roots = Array.from(document.querySelectorAll('[data-global-search-root]'));
        if (roots.length === 0) return;

        const RECENT_KEY = 'twinkle_recent_searches';
        const MAX_RECENT = 6;
        const cache = new Map();

        const mobileOverlay = document.getElementById('mobileSearchOverlay');
        const mobileToggle = document.getElementById('mobileSearchToggle');
        const closeMobileBtn = document.getElementById('closeMobileSearchBtn');
        const desktopInput = document.getElementById('searchFeedInputDesktop');
        const mobileInput = document.getElementById('searchFeedInputMobile');

        function loadRecent() {
            try {
                const raw = localStorage.getItem(RECENT_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed.filter((x) => typeof x === 'string' && x.trim() !== '') : [];
            } catch {
                return [];
            }
        }

        function saveRecent(query) {
            const cleaned = String(query || '').trim();
            if (!cleaned) return;
            try {
                const list = loadRecent().filter((item) => item.toLowerCase() !== cleaned.toLowerCase());
                list.unshift(cleaned);
                localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, MAX_RECENT)));
            } catch {
                // ignore storage failures
            }
        }

        function removeRecent(query) {
            try {
                const list = loadRecent().filter((item) => item !== query);
                localStorage.setItem(RECENT_KEY, JSON.stringify(list));
            } catch {
                // ignore
            }
        }

        function clearRecent() {
            try {
                localStorage.removeItem(RECENT_KEY);
            } catch {
                // ignore
            }
        }

        function appendHighlighted(parent, text, term) {
            const str = String(text ?? '');
            const cleanTerm = String(term ?? '').trim();
            if (!cleanTerm) {
                parent.appendChild(document.createTextNode(str));
                return;
            }

            const words = cleanTerm
                .split(/\s+/)
                .filter((w) => w.length >= 2)
                .map((w) => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));

            const patternStr = words.length > 0
                ? words.join('|')
                : cleanTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

            if (!patternStr) {
                parent.appendChild(document.createTextNode(str));
                return;
            }

            const regex = new RegExp(`(${patternStr})`, 'gi');
            let lastIndex = 0;
            let match;

            while ((match = regex.exec(str)) !== null) {
                if (match.index > lastIndex) {
                    parent.appendChild(document.createTextNode(str.slice(lastIndex, match.index)));
                }
                const mark = document.createElement('mark');
                mark.className = 'bg-accent/25 text-ink-strong rounded px-0.5';
                mark.textContent = match[0];
                parent.appendChild(mark);
                lastIndex = regex.lastIndex;
                if (match[0].length === 0) break;
            }

            if (lastIndex < str.length) {
                parent.appendChild(document.createTextNode(str.slice(lastIndex)));
            }
        }

        function makeAvatar(avatarUrl, initials, roundedClass) {
            const wrap = document.createElement('span');
            wrap.className = `w-7 h-7 ${roundedClass} overflow-hidden bg-surface-alt border border-hairline/25 flex items-center justify-center text-accent font-bold text-[11px] shrink-0`;
            if (avatarUrl) {
                const img = document.createElement('img');
                img.src = avatarUrl;
                img.alt = '';
                img.className = 'w-full h-full object-cover';
                wrap.appendChild(img);
            } else {
                wrap.textContent = initials || 'T';
            }
            return wrap;
        }

        function makeDevBadge() {
            const devBadge = document.createElement('span');
            devBadge.title = 'Developer';
            devBadge.className = 'badge-role-dev inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-400/50 shrink-0';
            devBadge.textContent = 'DEV';
            return devBadge;
        }

        function openMobileOverlay() {
            if (!mobileOverlay) return;
            mobileOverlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => mobileInput?.focus(), 20);
        }

        function closeMobileOverlay() {
            if (!mobileOverlay) return;
            mobileOverlay.classList.add('hidden');
            document.body.style.overflow = '';
        }

        mobileToggle?.addEventListener('click', openMobileOverlay);
        closeMobileBtn?.addEventListener('click', closeMobileOverlay);
        mobileOverlay?.addEventListener('click', (e) => {
            if (e.target === mobileOverlay) closeMobileOverlay();
        });

        roots.forEach((root) => {
            const form = root.querySelector('form');
            const input = root.querySelector('[data-global-search-input]');
            const clearBtn = root.querySelector('[data-global-search-clear]');
            const dropdown = root.querySelector('[data-global-search-dropdown]');
            const suggestUrl = root.getAttribute('data-suggest-url');
            const searchUrl = root.getAttribute('data-search-url');

            if (!form || !input || !dropdown || !suggestUrl || !searchUrl) return;

            let debounceTimer = null;
            let abortController = null;
            let activeIndex = -1;

            function updateClearVisibility() {
                if (!clearBtn) return;
                clearBtn.classList.toggle('hidden', input.value.trim() === '');
            }

            function hideDropdown() {
                dropdown.classList.add('hidden');
                activeIndex = -1;
            }

            function showDropdown() {
                dropdown.classList.remove('hidden');
            }

            function getOptions() {
                return Array.from(dropdown.querySelectorAll('[data-search-option]'));
            }

            function highlightOption(index) {
                const options = getOptions();
                options.forEach((opt, i) => {
                    opt.classList.toggle('bg-accent/15', i === index);
                    opt.setAttribute('aria-selected', i === index ? 'true' : 'false');
                });
                activeIndex = index;
                if (options[index]) {
                    options[index].scrollIntoView({ block: 'nearest' });
                }
            }

            function renderLoading() {
                dropdown.replaceChildren();
                const box = document.createElement('div');
                box.className = 'p-3 space-y-2.5';
                for (let i = 0; i < 3; i++) {
                    const row = document.createElement('div');
                    row.className = 'flex items-center gap-2.5 animate-pulse';
                    const circle = document.createElement('div');
                    circle.className = 'w-7 h-7 rounded-full bg-surface-alt';
                    const bar = document.createElement('div');
                    bar.className = 'h-3 flex-1 rounded bg-surface-alt';
                    row.append(circle, bar);
                    box.appendChild(row);
                }
                dropdown.appendChild(box);
                showDropdown();
            }

            function renderRecent() {
                const recent = loadRecent();
                dropdown.replaceChildren();

                if (recent.length === 0) {
                    const tip = document.createElement('div');
                    tip.className = 'px-3.5 py-3 text-xs text-ink-muted';
                    tip.textContent = 'Tip: prefix with t/ for communities or @ for users.';
                    dropdown.appendChild(tip);
                    showDropdown();
                    return;
                }

                const header = document.createElement('div');
                header.className = 'flex items-center justify-between px-3.5 py-2 border-b border-hairline/15 text-[11px] font-bold uppercase tracking-wider text-ink-muted';
                const title = document.createElement('span');
                title.textContent = 'Recent Searches';
                const clr = document.createElement('button');
                clr.type = 'button';
                clr.className = 'text-accent hover:underline font-semibold normal-case tracking-normal cursor-pointer';
                clr.textContent = 'Clear';
                clr.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    clearRecent();
                    renderRecent();
                });
                header.append(title, clr);
                dropdown.appendChild(header);

                const list = document.createElement('div');
                list.className = 'py-1';
                recent.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-2 px-3.5 py-2 hover:bg-surface-alt transition-colors';

                    const link = document.createElement('a');
                    link.href = `${searchUrl}?q=${encodeURIComponent(item)}`;
                    link.setAttribute('data-search-option', 'true');
                    link.className = 'flex-1 min-w-0 text-xs text-ink-strong truncate';
                    link.textContent = item;
                    link.addEventListener('click', () => saveRecent(item));

                    const rm = document.createElement('button');
                    rm.type = 'button';
                    rm.setAttribute('aria-label', `Remove ${item}`);
                    rm.className = 'text-ink-muted hover:text-ink-strong px-1 text-sm leading-none cursor-pointer';
                    rm.textContent = '×';
                    rm.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        removeRecent(item);
                        renderRecent();
                    });

                    row.append(link, rm);
                    list.appendChild(row);
                });
                dropdown.appendChild(list);
                showDropdown();
            }

            function renderSuggestions(data) {
                dropdown.replaceChildren();
                activeIndex = -1;

                const communities = data.communities || [];
                const users = data.users || [];
                const posts = data.posts || [];
                const term = data.term || '';
                const raw = data.raw || input.value.trim();

                if (communities.length === 0 && users.length === 0 && posts.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'px-4 py-4 text-center space-y-1';
                    const p1 = document.createElement('p');
                    p1.className = 'text-xs font-medium text-ink-strong';
                    p1.textContent = `No matches for "${raw}"`;
                    const p2 = document.createElement('p');
                    p2.className = 'text-[11px] text-ink-muted';
                    p2.textContent = 'Try a shorter keyword, t/ for communities, or @ for users.';
                    empty.append(p1, p2);
                    dropdown.appendChild(empty);
                    showDropdown();
                    return;
                }

                const addSectionHeader = (label) => {
                    const h = document.createElement('div');
                    h.className = 'px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-ink-muted bg-surface-alt/60 border-y border-hairline/10';
                    h.textContent = label;
                    dropdown.appendChild(h);
                };

                if (communities.length > 0) {
                    addSectionHeader('Communities');
                    communities.forEach((c) => {
                        const a = document.createElement('a');
                        a.href = c.url;
                        a.setAttribute('data-search-option', 'true');
                        a.className = 'flex items-center gap-2.5 px-3.5 py-2 nav-hover-gold transition-colors';
                        a.addEventListener('click', () => saveRecent(raw));

                        a.appendChild(makeAvatar(c.avatar_url, c.initials, 'rounded-lg'));

                        const meta = document.createElement('div');
                        meta.className = 'min-w-0 flex-1';

                        const top = document.createElement('div');
                        top.className = 'flex items-center gap-1.5 text-xs font-semibold text-ink-strong truncate';
                        const slugSpan = document.createElement('span');
                        slugSpan.appendChild(document.createTextNode('t/'));
                        appendHighlighted(slugSpan, c.name, term);
                        top.appendChild(slugSpan);

                        if (c.visibility === 'private') {
                            const priv = document.createElement('span');
                            priv.className = 'badge-role-purple px-1.5 py-0.5 text-[9px] font-bold uppercase rounded-full bg-purple-500/15 text-purple-300 border border-purple-400/40 shrink-0';
                            priv.textContent = 'Private';
                            top.appendChild(priv);
                        }

                        const sub = document.createElement('div');
                        sub.className = 'font-mono text-[11px] text-ink-muted truncate tabular-nums';
                        sub.textContent = `${c.members_count} members`;

                        meta.append(top, sub);
                        a.appendChild(meta);
                        dropdown.appendChild(a);
                    });
                }

                if (users.length > 0) {
                    addSectionHeader('Users');
                    users.forEach((u) => {
                        const a = document.createElement('a');
                        a.href = u.url;
                        a.setAttribute('data-search-option', 'true');
                        a.className = 'flex items-center gap-2.5 px-3.5 py-2 nav-hover-gold transition-colors';
                        a.addEventListener('click', () => saveRecent(raw));

                        a.appendChild(makeAvatar(u.avatar_url, u.initials, 'rounded-full'));

                        const meta = document.createElement('div');
                        meta.className = 'min-w-0 flex-1';

                        const top = document.createElement('div');
                        top.className = 'flex items-center gap-1.5 text-xs font-semibold text-ink-strong truncate';
                        const nameSpan = document.createElement('span');
                        appendHighlighted(nameSpan, u.name, term);
                        top.appendChild(nameSpan);

                        if (u.is_developer) {
                            top.appendChild(makeDevBadge());
                        }
                        if (u.is_site_banned) {
                            const banned = document.createElement('span');
                            banned.className = 'badge-role-rose px-1.5 py-0.5 text-[9px] font-bold uppercase rounded-full bg-rose-500/15 text-rose-300 border border-rose-400/40 shrink-0';
                            banned.textContent = 'Banned';
                            top.appendChild(banned);
                        }

                        const sub = document.createElement('div');
                        sub.className = 'font-mono text-[11px] text-ink-muted truncate';
                        sub.appendChild(document.createTextNode('u/'));
                        appendHighlighted(sub, u.username, term);

                        meta.append(top, sub);
                        a.appendChild(meta);
                        dropdown.appendChild(a);
                    });
                }

                if (posts.length > 0) {
                    addSectionHeader('Posts');
                    posts.forEach((p) => {
                        const a = document.createElement('a');
                        a.href = p.url;
                        a.setAttribute('data-search-option', 'true');
                        a.className = 'block px-3.5 py-2 nav-hover-gold transition-colors';
                        a.addEventListener('click', () => saveRecent(raw));

                        const titleDiv = document.createElement('div');
                        titleDiv.className = 'text-xs font-medium text-ink-strong truncate';
                        appendHighlighted(titleDiv, p.title, term);

                        const sub = document.createElement('div');
                        sub.className = 'font-mono text-[10px] text-ink-muted truncate tabular-nums mt-0.5';
                        sub.textContent = `t/${p.community_name} · ${p.score} pts · ${p.comments_count} comments`;

                        a.append(titleDiv, sub);
                        dropdown.appendChild(a);
                    });
                }

                const footer = document.createElement('a');
                footer.href = `${searchUrl}?q=${encodeURIComponent(raw)}`;
                footer.setAttribute('data-search-option', 'true');
                footer.className = 'block px-3.5 py-2.5 text-center text-xs font-semibold text-accent border-t border-hairline/15 hover:bg-surface-alt transition-colors';
                footer.textContent = `See all results for "${raw}" →`;
                footer.addEventListener('click', () => saveRecent(raw));
                dropdown.appendChild(footer);

                showDropdown();
            }

            async function fetchSuggestions(raw) {
                const key = raw.trim().toLowerCase();
                if (!key) {
                    renderRecent();
                    return;
                }

                if (cache.has(key)) {
                    renderSuggestions(cache.get(key));
                    return;
                }

                if (abortController) abortController.abort();
                abortController = new AbortController();
                renderLoading();

                try {
                    const res = await fetch(`${suggestUrl}?q=${encodeURIComponent(raw)}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        signal: abortController.signal,
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    cache.set(key, data);
                    if (input.value.trim().toLowerCase() === key) {
                        renderSuggestions(data);
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                }
            }

            updateClearVisibility();

            input.addEventListener('focus', () => {
                if (input.value.trim() === '') {
                    renderRecent();
                } else {
                    fetchSuggestions(input.value);
                }
            });

            input.addEventListener('input', () => {
                updateClearVisibility();
                if (debounceTimer) clearTimeout(debounceTimer);
                const val = input.value;
                if (val.trim() === '') {
                    renderRecent();
                    return;
                }
                debounceTimer = setTimeout(() => fetchSuggestions(val), 200);
            });

            input.addEventListener('keydown', (e) => {
                const options = getOptions();
                if (e.key === 'ArrowDown') {
                    if (dropdown.classList.contains('hidden')) return;
                    e.preventDefault();
                    const next = activeIndex + 1 < options.length ? activeIndex + 1 : 0;
                    highlightOption(next);
                } else if (e.key === 'ArrowUp') {
                    if (dropdown.classList.contains('hidden')) return;
                    e.preventDefault();
                    const prev = activeIndex - 1 >= 0 ? activeIndex - 1 : options.length - 1;
                    highlightOption(prev);
                } else if (e.key === 'Enter') {
                    if (activeIndex >= 0 && options[activeIndex]) {
                        e.preventDefault();
                        options[activeIndex].click();
                        window.location.href = options[activeIndex].href;
                    }
                } else if (e.key === 'Escape') {
                    hideDropdown();
                    if (root.closest('#mobileSearchOverlay')) {
                        closeMobileOverlay();
                    } else {
                        input.blur();
                    }
                }
            });

            clearBtn?.addEventListener('click', () => {
                input.value = '';
                updateClearVisibility();
                renderRecent();
                input.focus();
            });

            form.addEventListener('submit', () => {
                saveRecent(input.value);
            });

            document.addEventListener('click', (e) => {
                if (!root.contains(e.target)) {
                    hideDropdown();
                }
            });
        });

        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            const isEditable = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable;

            if ((e.key === '/' && !isEditable && !e.ctrlKey && !e.metaKey && !e.altKey)
                || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
                e.preventDefault();
                if (window.innerWidth < 768 && mobileOverlay) {
                    openMobileOverlay();
                } else if (desktopInput) {
                    desktopInput.focus();
                    desktopInput.select();
                }
            }
        });
    }
});