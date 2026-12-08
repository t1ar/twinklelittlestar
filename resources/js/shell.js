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

    // 2. Display Mode Toggle (Greyscale dari Dark Mode)
    const moonIcon = document.getElementById('themeIconMoon');
    const sunIcon = document.getElementById('themeIconSun');
    const dropdownThemeToggle = document.getElementById('dropdownThemeToggle');

    function syncThemeIcons() {
        const isLight = document.documentElement.classList.contains('light-theme');
        moonIcon?.classList.toggle('hidden', isLight);
        sunIcon?.classList.toggle('hidden', !isLight);
    }

    syncThemeIcons();

    dropdownThemeToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        const isLight = !document.documentElement.classList.contains('light-theme');
        document.documentElement.classList.toggle('light-theme', isLight);
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
        syncThemeIcons();
    });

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

    // 5. Tombol Create di Navbar agar langsung membuka form saat berada di /homepage
    const navCreatePostLink = document.getElementById('navCreatePostLink');
    const navCreateCommunityLink = document.getElementById('navCreateCommunityLink');

    navCreatePostLink?.addEventListener('click', (e) => {
        const openPostBtn = document.getElementById('openCreatePostBtn');
        if (openPostBtn) {
            e.preventDefault();
            openPostBtn.click();
            closeSidebar();
        }
    });

    navCreateCommunityLink?.addEventListener('click', (e) => {
        const openCommBtn = document.getElementById('openCreateCommunityBtn');
        if (openCommBtn) {
            e.preventDefault();
            openCommBtn.click();
            closeSidebar();
        }
    });

    if (window.location.hash === '#create-post') {
        document.getElementById('openCreatePostBtn')?.click();
    } else if (window.location.hash === '#create-community') {
        document.getElementById('openCreateCommunityBtn')?.click();
    }

    // Toggle submenu Create saat tombol Create diklik
    const navCreateToggle = document.getElementById('navCreateToggle');
    const navCreateSubmenu = document.getElementById('navCreateSubmenu');

    navCreateToggle?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        navCreateSubmenu?.classList.toggle('is-open');
    });

    // 6. Floating Messages Popover
    const floatingMessagesBtn = document.getElementById('floatingMessagesBtn');
    const messagesPopover = document.getElementById('messagesPopover');
    const closeMessagesPopover = document.getElementById('closeMessagesPopover');

    floatingMessagesBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        messagesPopover?.classList.toggle('hidden');
    });

    closeMessagesPopover?.addEventListener('click', (e) => {
        e.stopPropagation();
        messagesPopover?.classList.add('hidden');
    });

    messagesPopover?.addEventListener('click', (e) => {
        e.stopPropagation();
    });

    // 7. Lightbox perbesar gambar saat diklik
    const imageLightboxModal = document.getElementById('imageLightboxModal');
    const imageLightboxImg = document.getElementById('imageLightboxImg');
    const closeImageLightboxBtn = document.getElementById('closeImageLightboxBtn');

    function openLightbox(src) {
        if (!src || !imageLightboxModal || !imageLightboxImg) return;
        imageLightboxImg.src = src;
        imageLightboxModal.classList.remove('hidden');
    }

    function closeLightbox() {
        imageLightboxModal?.classList.add('hidden');
        if (imageLightboxImg) imageLightboxImg.removeAttribute('src');
    }

    document.addEventListener('click', (e) => {
        const clickedImg = e.target.closest('img.post-photo, article img[alt="Post media"], #profilePageAvatar, #modalAvatarPreview');
        if (clickedImg && clickedImg.getAttribute('src')) {
            e.stopPropagation();
            openLightbox(clickedImg.getAttribute('src'));
        }
    });

    closeImageLightboxBtn?.addEventListener('click', closeLightbox);

    imageLightboxModal?.addEventListener('click', (e) => {
        if (e.target === imageLightboxModal) {
            closeLightbox();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && imageLightboxModal && !imageLightboxModal.classList.contains('hidden')) {
            closeLightbox();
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
                return { label: 'Security', cls: 'bg-rose-500/15 text-rose-300 border-rose-400/40' };
            case 'mod_queue':
                return { label: 'Mod Queue', cls: 'bg-indigo-500/15 text-indigo-300 border-indigo-400/40' };
            case 'social':
                return { label: 'Social', cls: 'bg-sky-500/15 text-sky-300 border-sky-400/40' };
            default:
                return { label: 'Community', cls: 'bg-[#D4B06A]/15 text-[#F0D79A] border-[#D4B06A]/40' };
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
            link.className = 'block p-2 rounded-lg nav-hover-gold transition-colors' +
                (item.read ? '' : ' bg-[#060914] border border-[#D4B06A]/25');

            const topRow = document.createElement('div');
            topRow.className = 'flex items-center justify-between gap-2 mb-0.5';

            const meta = categoryBadgeMeta(item.category);
            const pill = document.createElement('span');
            pill.className = 'px-1.5 py-0.5 text-[9px] font-semibold uppercase rounded border ' + meta.cls;
            pill.textContent = meta.label;

            const timeWrap = document.createElement('span');
            timeWrap.className = 'text-[10px] text-[#C7D2E0]/60 flex items-center gap-1';
            timeWrap.textContent = item.created_at_human || '';

            if (!item.read) {
                const dot = document.createElement('span');
                dot.className = 'w-1.5 h-1.5 rounded-full bg-[#F0D79A] inline-block';
                timeWrap.appendChild(dot);
            }

            topRow.appendChild(pill);
            topRow.appendChild(timeWrap);

            const titleEl = document.createElement('p');
            titleEl.className = 'font-semibold text-[#FFFFFF] leading-snug';
            titleEl.textContent = item.title || 'Notification';

            link.appendChild(topRow);
            link.appendChild(titleEl);

            if (item.body) {
                const bodyEl = document.createElement('p');
                bodyEl.className = 'text-[#C7D2E0]/80 text-[11px] line-clamp-2 mt-0.5';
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