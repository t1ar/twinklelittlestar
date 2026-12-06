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
});