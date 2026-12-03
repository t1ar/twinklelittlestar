document.addEventListener('DOMContentLoaded', () => {
    const starField = document.getElementById('starField');
    if (starField) {
        const totalStars = 75;
        const sizes = [1, 1.5, 2, 2.5];
        const colors = ['#F8F6EE', '#C7D2E0', '#F0D79A'];

        for (let i = 0; i < totalStars; i++) {
            const star = document.createElement('span');
            const size = sizes[Math.floor(Math.random() * sizes.length)];
            const color = colors[Math.floor(Math.random() * colors.length)];

            const leftPct = 1 + Math.random() * 98;
            const topPct = 2 + Math.random() * 96;
            const duration = (2.4 + Math.random() * 4.2).toFixed(2) + 's';
            const delay = (-Math.random() * 5).toFixed(2) + 's';

            star.className = 'sky-star';
            star.style.width = size + 'px';
            star.style.height = size + 'px';
            star.style.left = leftPct.toFixed(2) + '%';
            star.style.top = topPct.toFixed(2) + '%';
            star.style.backgroundColor = color;
            star.style.boxShadow = size >= 2 ? `0 0 ${size * 2.5}px rgba(248, 246, 238, 0.45)` : 'none';
            star.style.animationDuration = duration;
            star.style.animationDelay = delay;

            starField.appendChild(star);
        }
    }

    // data user (khusus yg sudah login)
    const bodyEl = document.body;
    const rawUsername = (bodyEl?.dataset.authUsername || '').replace(/^@/, '').trim();
    const rawDisplayName = (bodyEl?.dataset.authName || '').trim();
    const currentUser = {
        displayName: rawDisplayName || rawUsername,
        username: rawUsername
    };

    const userDisplayNameEl = document.getElementById('userDisplayName');
    const userHandleEl = document.getElementById('userHandle');

    if (userDisplayNameEl && currentUser.displayName) {
        userDisplayNameEl.textContent = currentUser.displayName;
    }
    if (userHandleEl && currentUser.username) {
        userHandleEl.textContent = `@${currentUser.username}`;
    }

    // slidebar, dropdown notif & profil
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    const closeMobileSidebarBtn = document.getElementById('closeMobileSidebarBtn');
    const mobileSidebarBackdrop = document.getElementById('mobileSidebarBackdrop');
    const homeSidebar = document.getElementById('homeSidebar');
    const notifBtn = document.getElementById('notifBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifItems = document.getElementById('notifItems');
    const notifListEmpty = document.getElementById('notifListEmpty');
    const notifDot = document.getElementById('notifDot');
    const profileMenuBtn = document.getElementById('profileMenuBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    function openMobileSidebar() {
        homeSidebar?.classList.remove('-translate-x-full');
        homeSidebar?.classList.add('translate-x-0');
        mobileSidebarBackdrop?.classList.remove('hidden');
    }

    function closeMobileSidebar() {
        if (window.innerWidth < 1024) {
            homeSidebar?.classList.remove('translate-x-0');
            homeSidebar?.classList.add('-translate-x-full');
        }
        mobileSidebarBackdrop?.classList.add('hidden');
    }

    mobileSidebarToggle?.addEventListener('click', () => {
        if (homeSidebar?.classList.contains('-translate-x-full')) {
            openMobileSidebar();
        } else {
            closeMobileSidebar();
        }
    });

    closeMobileSidebarBtn?.addEventListener('click', closeMobileSidebar);
    mobileSidebarBackdrop?.addEventListener('click', closeMobileSidebar);

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            homeSidebar?.classList.remove('-translate-x-full');
            homeSidebar?.classList.add('translate-x-0');
            mobileSidebarBackdrop?.classList.add('hidden');
        } else if (mobileSidebarBackdrop?.classList.contains('hidden')) {
            homeSidebar?.classList.remove('translate-x-0');
            homeSidebar?.classList.add('-translate-x-full');
        }
    });

    notifBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        profileDropdown?.classList.add('hidden');
        notifDropdown?.classList.toggle('hidden');
        notifDot?.classList.add('hidden');
    });

    profileMenuBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.toggle('hidden');
    });

    document.addEventListener('click', () => {
        notifDropdown?.classList.add('hidden');
        profileDropdown?.classList.add('hidden');
    });

    function pushNotif(text) {
        if (!notifItems) return;
        notifListEmpty?.classList.add('hidden');
        notifDot?.classList.remove('hidden');
        const row = document.createElement('p');
        row.className = 'theme-text-secondary text-[#C7D2E0] border-t border-[#C7D2E0]/15 pt-1.5';
        row.textContent = text;
        notifItems.prepend(row);
    }

    const feedList = document.getElementById('feedList');
    const emptyFeedState = document.getElementById('emptyFeedState');

    const openCreatePostBtn = document.getElementById('openCreatePostBtn');
    const createPostForm = document.getElementById('createPostForm');
    const cancelPostBtn = document.getElementById('cancelPostBtn');
    const postContentInput = document.getElementById('postContentInput');
    const pickPostImageBtn = document.getElementById('pickPostImageBtn');
    const postImageInput = document.getElementById('postImageInput');
    const postImagePreviewWrap = document.getElementById('postImagePreviewWrap');
    const postImagePreview = document.getElementById('postImagePreview');
    const removePostImageBtn = document.getElementById('removePostImageBtn');
    const postCommunitySelect = document.getElementById('postCommunitySelect');
    const postError = document.getElementById('postError');

    const openCreateCommunityBtn = document.getElementById('openCreateCommunityBtn');
    const createCommunityForm = document.getElementById('createCommunityForm');
    const cancelCommunityBtn = document.getElementById('cancelCommunityBtn');
    const newCommunityNameInput = document.getElementById('newCommunityName');
    const communityError = document.getElementById('communityError');
    const communityList = document.getElementById('communityList');
    const emptyCommunityHint = document.getElementById('emptyCommunityHint');
    const activeCommunityBanner = document.getElementById('activeCommunityBanner');
    const activeCommunityPill = document.getElementById('activeCommunityPill');
    const clearCommunityFilterBtn = document.getElementById('clearCommunityFilterBtn');

    const filterButtons = document.querySelectorAll('.feed-filter-btn');
    const bookmarkCountBadge = document.getElementById('bookmarkCountBadge');
    const searchFeedInputDesktop = document.getElementById('searchFeedInputDesktop');
    const searchFeedInputMobile = document.getElementById('searchFeedInputMobile');

    let currentFilter = 'all';
    let selectedCommunity = '';
    let searchQuery = '';
    let nextPostId = 1;
    let draftPostImageUrl = '';

    function resetDraftImage() {
        draftPostImageUrl = '';
        if (postImageInput) postImageInput.value = '';
        postImagePreview?.removeAttribute('src');
        postImagePreviewWrap?.classList.add('hidden');
    }

    // jumlah bookmark
    function updateBookmarkBadge() {
        const count = document.querySelectorAll('.post-card[data-bookmarked="true"]').length;
        if (bookmarkCountBadge) {
            bookmarkCountBadge.textContent = String(count);
        }
    }

    // community & feed komunitas
    function syncCommunityFeedState() {
        document.querySelectorAll('.community-filter-btn').forEach((b) => {
            const active = selectedCommunity && b.getAttribute('data-community')?.toLowerCase() === selectedCommunity.toLowerCase();
            b.classList.toggle('bg-[#D4B06A]', active);
            b.classList.toggle('text-[#0A1026]', active);
            b.classList.toggle('border-[#D4B06A]', active);
            b.classList.toggle('font-semibold', active);
            b.classList.toggle('bg-[#0A1026]/65', !active);
            b.classList.toggle('text-[#F0D79A]', !active);
            b.classList.toggle('border-[#D4B06A]/45', !active);
        });

        if (activeCommunityBanner && activeCommunityPill) {
            activeCommunityBanner.classList.toggle('hidden', !selectedCommunity);
            activeCommunityPill.textContent = selectedCommunity ? `# ${selectedCommunity}` : '';
        }
    }

    // feed community tertentu
    function selectCommunityFeed(name) {
        selectedCommunity = selectedCommunity.toLowerCase() === name.toLowerCase() ? '' : name;
        syncCommunityFeedState();
        applyFeedFilter();
    }

    clearCommunityFilterBtn?.addEventListener('click', () => {
        selectedCommunity = '';
        syncCommunityFeedState();
        applyFeedFilter();
    });

    // filter feed
    function applyFeedFilter() {
        const cards = document.querySelectorAll('.post-card');
        let visibleCount = 0;

        cards.forEach((card) => {
            const isBookmarked = card.getAttribute('data-bookmarked') === 'true';
            const postCommunity = (card.getAttribute('data-community') || '').toLowerCase();
            const postAuthor = (card.getAttribute('data-author') || '').toLowerCase();
            const postText = (card.querySelector('.post-body')?.textContent || '').toLowerCase();

            const matchFilter = currentFilter === 'all' || (currentFilter === 'bookmarked' && isBookmarked);
            const matchCommunity = !selectedCommunity || postCommunity === selectedCommunity.toLowerCase();
            const matchSearch =
                !searchQuery ||
                postText.includes(searchQuery) ||
                postAuthor.includes(searchQuery) ||
                postCommunity.includes(searchQuery);

            const shouldShow = matchFilter && matchCommunity && matchSearch;
            card.classList.toggle('hidden', !shouldShow);
            if (shouldShow) visibleCount++;
        });

        if (emptyFeedState) {
            emptyFeedState.classList.toggle('hidden', visibleCount > 0);
        }
    }

    // helper handler balas pada tiap saling balas komen
    function attachReplyItemHandler(itemEl, replyItemsContainer, replyCountEl) {
        const subBtn = itemEl.querySelector('.reply-item-btn');
        const subForm = itemEl.querySelector('.sub-reply-form');
        const subInput = itemEl.querySelector('.sub-reply-input');
        const subList = itemEl.querySelector('.sub-reply-items');
        const targetHandle = itemEl.getAttribute('data-reply-author') || `@${currentUser.username}`;

        subBtn?.addEventListener('click', () => {
            subForm?.classList.toggle('hidden');
            if (subInput && !subInput.value.trim()) {
                subInput.value = `${targetHandle} `;
            }
            subInput?.focus();
        });

        subForm?.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const text = subInput?.value.trim() || '';
            if (!text || !subList) return;

            const nestedItem = document.createElement('div');
            nestedItem.setAttribute('data-reply-author', `@${currentUser.username}`);
            nestedItem.className = 'reply-item theme-field-box bg-[#0A1026]/50 rounded-md px-3 py-2 space-y-1.5 border-l-2 border-[#D4B06A]/45';
            nestedItem.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs leading-snug">
                        <span class="font-semibold text-[#F0D79A] reply-author-label"></span>
                        <span class="theme-text-secondary text-[#C7D2E0] reply-text-label"></span>
                    </p>
                    <button type="button" class="reply-item-btn text-[11px] text-[#C7D2E0] hover:text-[#F0D79A] cursor-pointer shrink-0">Reply</button>
                </div>
                <form class="sub-reply-form hidden flex items-center gap-2 pt-1">
                    <input type="text" placeholder="Balas balasan"
                        class="sub-reply-input theme-input flex-1 bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/50 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-2.5 py-1 focus:outline-none">
                    <button type="submit"
                        class="px-2.5 py-1 rounded text-[11px] font-semibold bg-[#D4B06A] text-[#0A1026] hover:bg-[#F0D79A] cursor-pointer">
                        Send
                    </button>
                </form>
                <div class="sub-reply-items space-y-1.5 pl-2"></div>
            `;

            nestedItem.querySelector('.reply-author-label').textContent = `@${currentUser.username}:`;
            nestedItem.querySelector('.reply-text-label').textContent = text;
            subList.appendChild(nestedItem);
            attachReplyItemHandler(nestedItem, replyItemsContainer, replyCountEl);

            if (replyCountEl && replyItemsContainer) {
                const totalReplies = replyItemsContainer.querySelectorAll('.reply-item').length;
                replyCountEl.textContent = `(${totalReplies})`;
            }
            subInput.value = '';
            subForm.classList.add('hidden');
        });
    }

    // like, dislike, bookmark, menu titik tiga, hapus postingan, dan reply
    function bindPostEvents(card) {
        const likeBtn = card.querySelector('.like-btn');
        const likeCountEl = card.querySelector('.like-count');
        const dislikeBtn = card.querySelector('.dislike-btn');
        const dislikeCountEl = card.querySelector('.dislike-count');
        const communityBadgeBtn = card.querySelector('.post-community-badge');
        const moreBtn = card.querySelector('.post-more-btn');
        const moreMenu = card.querySelector('.post-more-menu');
        const menuBookmarkBtn = card.querySelector('.menu-bookmark-btn');
        const menuBookmarkText = card.querySelector('.menu-bookmark-text');
        const menuDeleteBtn = card.querySelector('.menu-delete-btn');
        const bookmarkBtn = card.querySelector('.bookmark-btn');
        const bookmarkIcon = card.querySelector('.bookmark-icon');
        const replyToggleBtn = card.querySelector('.reply-toggle-btn');
        const replyCountEl = card.querySelector('.reply-count');
        const replyBox = card.querySelector('.reply-box');
        const replyForm = card.querySelector('.reply-form');
        const replyInput = card.querySelector('.reply-input');
        const replyItems = card.querySelector('.reply-items');

        function setLikeState(active) {
            const curr = parseInt(likeCountEl?.textContent || '0', 10);
            const wasActive = card.getAttribute('data-liked') === 'true';
            if (active === wasActive) return;

            const next = active ? curr + 1 : Math.max(0, curr - 1);
            card.setAttribute('data-liked', String(active));
            if (likeCountEl) likeCountEl.textContent = String(next);
            likeBtn?.classList.toggle('text-[#F0D79A]', active);
            likeBtn?.classList.toggle('font-semibold', active);
        }

        function setDislikeState(active) {
            const curr = parseInt(dislikeCountEl?.textContent || '0', 10);
            const wasActive = card.getAttribute('data-disliked') === 'true';
            if (active === wasActive) return;

            const next = active ? curr + 1 : Math.max(0, curr - 1);
            card.setAttribute('data-disliked', String(active));
            if (dislikeCountEl) dislikeCountEl.textContent = String(next);
            dislikeBtn?.classList.toggle('text-red-300', active);
            dislikeBtn?.classList.toggle('font-semibold', active);
        }

        function syncBookmarkVisual(isBookmarked) {
            card.setAttribute('data-bookmarked', String(isBookmarked));
            bookmarkBtn?.classList.toggle('text-[#F0D79A]', isBookmarked);
            bookmarkIcon?.setAttribute('fill', isBookmarked ? 'currentColor' : 'none');
            if (menuBookmarkText) {
                menuBookmarkText.textContent = isBookmarked ? 'Hapus bookmark' : 'Bookmark';
            }
        }

        function toggleBookmark() {
            const nextBookmarked = card.getAttribute('data-bookmarked') !== 'true';
            syncBookmarkVisual(nextBookmarked);
            updateBookmarkBadge();
            applyFeedFilter();
        }

        likeBtn?.addEventListener('click', () => {
            const nextLiked = card.getAttribute('data-liked') !== 'true';
            if (nextLiked && card.getAttribute('data-disliked') === 'true') {
                setDislikeState(false);
            }
            setLikeState(nextLiked);
        });

        // dislike + like mati klo dislike
        dislikeBtn?.addEventListener('click', () => {
            const nextDisliked = card.getAttribute('data-disliked') !== 'true';
            if (nextDisliked && card.getAttribute('data-liked') === 'true') {
                setLikeState(false);
            }
            setDislikeState(nextDisliked);
        });

        // klik pill community di post buat masuk ke feed komunitasnya
        communityBadgeBtn?.addEventListener('click', () => {
            const commName = card.getAttribute('data-community') || '';
            if (commName) selectCommunityFeed(commName);
        });

        moreBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            document.querySelectorAll('.post-more-menu').forEach((m) => {
                if (m !== moreMenu) m.classList.add('hidden');
            });
            moreMenu?.classList.toggle('hidden');
        });

        document.addEventListener('click', () => {
            moreMenu?.classList.add('hidden');
        });

        menuBookmarkBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            moreMenu?.classList.add('hidden');
            toggleBookmark();
        });

        menuDeleteBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            moreMenu?.classList.add('hidden');
            card.remove();
            updateBookmarkBadge();
            applyFeedFilter();
        });

        bookmarkBtn?.addEventListener('click', toggleBookmark);

        replyToggleBtn?.addEventListener('click', () => {
            replyBox?.classList.toggle('hidden');
        });

        replyForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const text = replyInput?.value.trim() || '';
            if (!text || !replyItems) return;

            const item = document.createElement('div');
            item.setAttribute('data-reply-author', `@${currentUser.username}`);
            item.className = 'reply-item theme-field-box bg-[#0A1026]/50 rounded-md px-3 py-2 space-y-1.5';
            item.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs leading-snug">
                        <span class="font-semibold text-[#F0D79A] reply-author-label"></span>
                        <span class="theme-text-secondary text-[#C7D2E0] reply-text-label"></span>
                    </p>
                    <button type="button" class="reply-item-btn text-[11px] text-[#C7D2E0] hover:text-[#F0D79A] cursor-pointer shrink-0">Reply</button>
                </div>
                <form class="sub-reply-form hidden flex items-center gap-2 pt-1">
                    <input type="text" placeholder="Balas balasan"
                        class="sub-reply-input theme-input flex-1 bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/50 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-2.5 py-1 focus:outline-none">
                    <button type="submit"
                        class="px-2.5 py-1 rounded text-[11px] font-semibold bg-[#D4B06A] text-[#0A1026] hover:bg-[#F0D79A] cursor-pointer">
                        Send
                    </button>
                </form>
                <div class="sub-reply-items space-y-1.5 pl-2"></div>
            `;
            item.querySelector('.reply-author-label').textContent = `@${currentUser.username}:`;
            item.querySelector('.reply-text-label').textContent = text;
            replyItems.appendChild(item);
            attachReplyItemHandler(item, replyItems, replyCountEl);

            if (replyCountEl) {
                const totalReplies = replyItems.querySelectorAll('.reply-item').length;
                replyCountEl.textContent = `(${totalReplies})`;
            }
            replyInput.value = '';
        });
    }

    // ikon foto untuk file picker & preview foto
    pickPostImageBtn?.addEventListener('click', () => {
        postImageInput?.click();
    });

    removePostImageBtn?.addEventListener('click', () => {
        resetDraftImage();
    });

    postImageInput?.addEventListener('change', () => {
        const file = postImageInput.files?.[0];
        if (!file) {
            resetDraftImage();
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            draftPostImageUrl = String(ev.target?.result || '');
            if (postImagePreview && draftPostImageUrl) {
                postImagePreview.src = draftPostImageUrl;
                postImagePreviewWrap?.classList.remove('hidden');
            }
        };
        reader.readAsDataURL(file);
    });

    // form create post
    openCreatePostBtn?.addEventListener('click', () => {
        createPostForm?.classList.remove('hidden');
        createCommunityForm?.classList.add('hidden');
        postContentInput?.focus();
    });

    cancelPostBtn?.addEventListener('click', () => {
        createPostForm?.classList.add('hidden');
        postError?.classList.remove('is-visible');
        if (postContentInput) postContentInput.value = '';
        resetDraftImage();
    });

    // form new community
    openCreateCommunityBtn?.addEventListener('click', () => {
        createCommunityForm?.classList.remove('hidden');
        createPostForm?.classList.add('hidden');
        newCommunityNameInput?.focus();
    });

    cancelCommunityBtn?.addEventListener('click', () => {
        createCommunityForm?.classList.add('hidden');
        communityError?.classList.remove('is-visible');
        if (newCommunityNameInput) newCommunityNameInput.value = '';
    });

    // tambah community baru ke daftar, langsung masuk ke feed-nya & dropdown post
    createCommunityForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const name = newCommunityNameInput?.value.trim() || '';
        const invalid = name.length === 0;
        communityError?.classList.toggle('is-visible', invalid);
        if (invalid || !communityList) return;

        emptyCommunityHint?.classList.add('hidden');

        const existingBtn = Array.from(document.querySelectorAll('.community-filter-btn')).find(
            (b) => (b.getAttribute('data-community') || '').toLowerCase() === name.toLowerCase()
        );
        const canonicalName = existingBtn ? existingBtn.getAttribute('data-community') : name;

        if (!existingBtn) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-community', canonicalName);
            btn.className = 'community-pill-badge community-filter-btn max-w-full px-3 py-1 rounded-full text-xs font-medium bg-[#0A1026]/65 border border-[#D4B06A]/45 text-[#F0D79A] hover:border-[#F0D79A] transition-colors cursor-pointer truncate';
            btn.textContent = `# ${canonicalName}`;

            btn.addEventListener('click', () => {
                selectCommunityFeed(canonicalName);
                closeMobileSidebar();
            });

            communityList.appendChild(btn);

            if (postCommunitySelect) {
                const opt = document.createElement('option');
                opt.value = canonicalName;
                opt.textContent = canonicalName;
                postCommunitySelect.appendChild(opt);
            }
        }

        if (postCommunitySelect) {
            postCommunitySelect.value = canonicalName;
        }

        selectedCommunity = canonicalName;
        syncCommunityFeedState();
        applyFeedFilter();
        pushNotif(`Community #${canonicalName} dibuat`);

        newCommunityNameInput.value = '';
        createCommunityForm.classList.add('hidden');
        closeMobileSidebar();
    });

    // handler all feed & bookmarks
    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.getAttribute('data-filter') || 'all';

            filterButtons.forEach((b) => {
                b.classList.remove('bg-[#D4B06A]', 'text-[#0A1026]', 'font-semibold');
                b.classList.add('theme-tab-idle', 'font-medium', 'text-[#C7D2E0]');
            });

            btn.classList.remove('theme-tab-idle', 'font-medium', 'text-[#C7D2E0]');
            btn.classList.add('bg-[#D4B06A]', 'text-[#0A1026]', 'font-semibold');

            applyFeedFilter();
            closeMobileSidebar();
        });
    });

    // pencarian
    function handleSearchChange(val) {
        searchQuery = (val || '').trim().toLowerCase();
        if (searchFeedInputDesktop && searchFeedInputDesktop.value !== val) {
            searchFeedInputDesktop.value = val;
        }
        if (searchFeedInputMobile && searchFeedInputMobile.value !== val) {
            searchFeedInputMobile.value = val;
        }
        applyFeedFilter();
    }

    searchFeedInputDesktop?.addEventListener('input', () => handleSearchChange(searchFeedInputDesktop.value));
    searchFeedInputMobile?.addEventListener('input', () => handleSearchChange(searchFeedInputMobile.value));

    // tambah postingan baru
    createPostForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const content = postContentInput?.value.trim() || '';
        const community = postCommunitySelect?.value || '';
        const hasImage = Boolean(draftPostImageUrl);
        const isEmpty = !content && !hasImage;
        postError?.classList.toggle('is-visible', isEmpty);
        if (isEmpty || !feedList) return;

        const article = document.createElement('article');
        article.setAttribute('data-post-id', String(nextPostId++));
        article.setAttribute('data-community', community);
        article.setAttribute('data-author', `${currentUser.displayName} @${currentUser.username}`);
        article.className = 'post-card theme-card bg-[#142852]/55 backdrop-blur-sm border border-[#C7D2E0]/20 rounded-xl p-5 space-y-3';

        article.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <div class="min-w-0">
                        <p class="theme-field-value text-sm font-semibold text-[#F8F6EE] truncate">
                            <span class="post-display-name"></span>
                            <span class="theme-text-secondary font-normal text-xs text-[#C7D2E0] post-username"></span>
                        </p>
                        <p class="theme-text-secondary text-[11px] text-[#C7D2E0]/75">Just now</p>
                    </div>
                    <button type="button" class="post-community-badge community-pill-badge max-w-full text-[11px] font-medium px-3 py-1 rounded-full bg-[#0A1026]/65 border border-[#D4B06A]/45 text-[#F0D79A] hover:border-[#F0D79A] transition-colors cursor-pointer truncate"></button>
                </div>

                <div class="relative shrink-0">
                    <button type="button" aria-label="Opsi postingan"
                        class="post-more-btn theme-btn-outline p-1.5 rounded-full text-[#C7D2E0] hover:text-[#F0D79A] border border-transparent hover:border-[#D4B06A]/35 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="5" r="1.8"/>
                            <circle cx="12" cy="12" r="1.8"/>
                            <circle cx="12" cy="19" r="1.8"/>
                        </svg>
                    </button>

                    <div class="post-more-menu hidden theme-card absolute right-0 mt-1.5 w-40 rounded-xl bg-[#142852]/95 backdrop-blur-md border border-[#D4B06A]/45 shadow-xl py-1 z-30 text-xs">
                        <button type="button" class="menu-bookmark-btn w-full text-left px-3.5 py-2 text-[#F8F6EE] hover:bg-[#0A1026]/60 hover:text-[#F0D79A] transition-colors cursor-pointer">
                            <span class="menu-bookmark-text">Bookmark</span>
                        </button>
                        <button type="button" class="menu-delete-btn w-full text-left px-3.5 py-2 text-red-300 hover:bg-[#0A1026]/60 hover:text-red-200 transition-colors cursor-pointer">
                            Hapus postingan
                        </button>
                    </div>
                </div>
            </div>
            <p class="post-body theme-text-secondary text-sm text-[#C7D2E0] leading-relaxed"></p>
            <img class="post-photo hidden w-full max-h-96 object-cover rounded-lg border border-[#C7D2E0]/20" alt="Foto Postingan">
            <div class="w-full h-[1px] bg-[#C7D2E0]/15"></div>
            <div class="flex items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-4">
                    <button type="button" class="like-btn theme-text-secondary inline-flex items-center gap-1.5 text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                        <span>&hearts;</span>
                        <span class="like-count font-semibold">0</span>
                        <span>Like</span>
                    </button>
                    <button type="button" class="dislike-btn theme-text-secondary inline-flex items-center gap-1.5 text-[#C7D2E0] hover:text-red-300 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09L10.5 9l3 2.5-2.5 3.5L13 18l-1 3.35zm4.5-18.35c-1.15 0-2.25.38-3.15 1.07L12 8.5l3 2.5-2.5 3.5L14.5 18l7.5-9.5C22 5.42 19.58 3 16.5 3z"/>
                        </svg>
                        <span class="dislike-count font-semibold">0</span>
                        <span>Dislike</span>
                    </button>
                    <button type="button" class="reply-toggle-btn theme-text-secondary inline-flex items-center gap-1.5 text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                        <span>Reply</span>
                        <span class="reply-count text-[11px] opacity-80">(0)</span>
                    </button>
                </div>

                <button type="button" aria-label="Bookmark"
                    class="bookmark-btn theme-text-secondary p-1.5 rounded-full text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                    <svg class="bookmark-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                    </svg>
                </button>
            </div>
            <div class="reply-box hidden pt-2 space-y-2 border-t border-[#C7D2E0]/15">
                <div class="reply-items space-y-1.5 text-xs"></div>
                <form class="reply-form flex items-center gap-2 pt-1">
                    <input type="text" placeholder="Tulis balasan"
                        class="reply-input theme-input flex-1 bg-[#C7D2E0]/15 border-b border-[#C7D2E0]/50 focus:border-[#F0D79A] text-[#F8F6EE] text-xs px-3 py-1.5 focus:outline-none">
                    <button type="submit"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold bg-[#D4B06A] text-[#0A1026] hover:bg-[#F0D79A] transition-colors cursor-pointer">
                        Send
                    </button>
                </form>
            </div>
        `;

        article.querySelector('.post-display-name').textContent = currentUser.displayName;
        article.querySelector('.post-username').textContent = `@${currentUser.username}`;
        const bodyTextEl = article.querySelector('.post-body');
        if (content) {
            bodyTextEl.textContent = content;
        } else {
            bodyTextEl.remove();
        }

        const photoEl = article.querySelector('.post-photo');
        if (hasImage && photoEl) {
            photoEl.src = draftPostImageUrl;
            photoEl.classList.remove('hidden');
        } else {
            photoEl?.remove();
        }

        const badgeEl = article.querySelector('.post-community-badge');
        if (community) {
            badgeEl.textContent = `# ${community}`;
        } else {
            badgeEl.remove();
        }

        feedList.prepend(article);
        bindPostEvents(article);
        updateBookmarkBadge();
        applyFeedFilter();
        pushNotif(`Postingan baru oleh @${currentUser.username}`);

        postContentInput.value = '';
        resetDraftImage();
        createPostForm.classList.add('hidden');
        closeMobileSidebar();
    });

    updateBookmarkBadge();
    applyFeedFilter();
});