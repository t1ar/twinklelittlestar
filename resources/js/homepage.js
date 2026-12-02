document.addEventListener('DOMContentLoaded', () => {
    //data profil dinamis (display name di atas, username di bawah)
    const currentUser = {
        displayName: 'Mau ayam',
        username: 'Saylly'
    };

    const userDisplayNameEl = document.getElementById('userDisplayName');
    const userHandleEl = document.getElementById('userHandle');

    if (userDisplayNameEl) userDisplayNameEl.textContent = currentUser.displayName;
    if (userHandleEl) userHandleEl.textContent = `@${currentUser.username}`;

    const feedList = document.getElementById('feedList');
    const emptyFeedState = document.getElementById('emptyFeedState');

    const openCreatePostBtn = document.getElementById('openCreatePostBtn');
    const createPostForm = document.getElementById('createPostForm');
    const cancelPostBtn = document.getElementById('cancelPostBtn');
    const postContentInput = document.getElementById('postContentInput');
    const postCommunitySelect = document.getElementById('postCommunitySelect');
    const postError = document.getElementById('postError');

    const openCreateCommunityBtn = document.getElementById('openCreateCommunityBtn');
    const createCommunityForm = document.getElementById('createCommunityForm');
    const cancelCommunityBtn = document.getElementById('cancelCommunityBtn');
    const newCommunityNameInput = document.getElementById('newCommunityName');
    const communityError = document.getElementById('communityError');
    const communityList = document.getElementById('communityList');
    const emptyCommunityHint = document.getElementById('emptyCommunityHint');

    const filterButtons = document.querySelectorAll('.feed-filter-btn');
    const bookmarkCountBadge = document.getElementById('bookmarkCountBadge');
    const searchFeedInput = document.getElementById('searchFeedInput');

    let currentFilter = 'all';
    let selectedCommunity = '';
    let searchQuery = '';
    let nextPostId = 1;

    //update jumlah bookmark
    function updateBookmarkBadge() {
        const count = document.querySelectorAll('.post-card[data-bookmarked="true"]').length;
        if (bookmarkCountBadge) {
            bookmarkCountBadge.textContent = String(count);
        }
    }

    //filter berdasarkan tab (all/bookmarks), community aktif, dan pencarian teks bebas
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

    //like, bookmark, dan reply
    function bindPostEvents(card) {
        const likeBtn = card.querySelector('.like-btn');
        const likeCountEl = card.querySelector('.like-count');
        const bookmarkBtn = card.querySelector('.bookmark-btn');
        const bookmarkLabel = card.querySelector('.bookmark-label');
        const replyToggleBtn = card.querySelector('.reply-toggle-btn');
        const replyCountEl = card.querySelector('.reply-count');
        const replyBox = card.querySelector('.reply-box');
        const replyForm = card.querySelector('.reply-form');
        const replyInput = card.querySelector('.reply-input');
        const replyItems = card.querySelector('.reply-items');

        likeBtn?.addEventListener('click', () => {
            const isLiked = card.getAttribute('data-liked') === 'true';
            const currentCount = parseInt(likeCountEl?.textContent || '0', 10);
            const nextCount = isLiked ? Math.max(0, currentCount - 1) : currentCount + 1;

            card.setAttribute('data-liked', String(!isLiked));
            if (likeCountEl) likeCountEl.textContent = String(nextCount);
            likeBtn.classList.toggle('text-[#F0D79A]', !isLiked);
            likeBtn.classList.toggle('font-semibold', !isLiked);
        });

        bookmarkBtn?.addEventListener('click', () => {
            const isBookmarked = card.getAttribute('data-bookmarked') === 'true';
            const nextBookmarked = !isBookmarked;

            card.setAttribute('data-bookmarked', String(nextBookmarked));
            if (bookmarkLabel) {
                bookmarkLabel.textContent = nextBookmarked ? 'Bookmarked' : 'Bookmark';
            }
            bookmarkBtn.classList.toggle('text-[#F0D79A]', nextBookmarked);
            bookmarkBtn.classList.toggle('font-semibold', nextBookmarked);

            updateBookmarkBadge();
            applyFeedFilter();
        });

        replyToggleBtn?.addEventListener('click', () => {
            replyBox?.classList.toggle('hidden');
        });

        replyForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const text = replyInput?.value.trim() || '';
            if (!text || !replyItems) return;

            const item = document.createElement('div');
            item.className = 'theme-field-box bg-[#0A1026]/50 rounded-md px-3 py-2';
            item.innerHTML = `<span class="font-semibold text-[#F0D79A]"></span> <span class="theme-text-secondary text-[#C7D2E0]"></span>`;
            item.querySelector('span:first-child').textContent = `@${currentUser.username}:`;
            item.querySelector('span:last-child').textContent = text;
            replyItems.appendChild(item);

            if (replyCountEl) replyCountEl.textContent = `(${replyItems.children.length})`;
            replyInput.value = '';
        });
    }

    //buka/tutup form create post dari sidebar
    openCreatePostBtn?.addEventListener('click', () => {
        createPostForm?.classList.remove('hidden');
        createCommunityForm?.classList.add('hidden');
        postContentInput?.focus();
    });

    cancelPostBtn?.addEventListener('click', () => {
        createPostForm?.classList.add('hidden');
        postError?.classList.remove('is-visible');
        if (postContentInput) postContentInput.value = '';
    });

    //buka/tutup form new community dari sidebar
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

    //tambah community baru ke daftar & dropdown post
    createCommunityForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const name = newCommunityNameInput?.value.trim() || '';
        const invalid = name.length === 0;
        communityError?.classList.toggle('is-visible', invalid);
        if (invalid || !communityList) return;

        emptyCommunityHint?.classList.add('hidden');

        const li = document.createElement('li');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('data-community', name);
        btn.className = 'community-filter-btn theme-tab-idle w-full text-left px-3 py-1.5 rounded-md text-xs text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer truncate';
        btn.textContent = `# ${name}`;

        btn.addEventListener('click', () => {
            selectedCommunity = selectedCommunity === name ? '' : name;
            document.querySelectorAll('.community-filter-btn').forEach((b) => {
                const active = selectedCommunity && b.getAttribute('data-community') === selectedCommunity;
                b.classList.toggle('bg-[#0A1026]/70', active);
                b.classList.toggle('text-[#F0D79A]', active);
                b.classList.toggle('font-semibold', active);
            });
            applyFeedFilter();
        });

        li.appendChild(btn);
        communityList.appendChild(li);

        if (postCommunitySelect) {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            postCommunitySelect.appendChild(opt);
            postCommunitySelect.value = name;
        }

        newCommunityNameInput.value = '';
        createCommunityForm.classList.add('hidden');
    });

    //handler all feed / bookmarks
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
        });
    });

    //pencarian teks bebas (nama, kata, atau community)
    searchFeedInput?.addEventListener('input', () => {
        searchQuery = searchFeedInput.value.trim().toLowerCase();
        applyFeedFilter();
    });

    //tambah postingan baru
    createPostForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const content = postContentInput?.value.trim() || '';
        const community = postCommunitySelect?.value || '';
        const isEmpty = content.length === 0;
        postError?.classList.toggle('is-visible', isEmpty);
        if (isEmpty || !feedList) return;

        const article = document.createElement('article');
        article.setAttribute('data-post-id', String(nextPostId++));
        article.setAttribute('data-community', community);
        article.setAttribute('data-author', `${currentUser.displayName} @${currentUser.username}`);
        article.className = 'post-card theme-card bg-gradient-to-br from-[#254A7A] via-[#142852] to-[#0A1026] border border-[#C7D2E0]/20 rounded-xl p-5 space-y-3';

        article.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="theme-field-value text-sm font-semibold text-[#F8F6EE]">
                        <span class="post-display-name"></span>
                        <span class="theme-text-secondary font-normal text-xs text-[#C7D2E0] post-username"></span>
                    </p>
                    <p class="theme-text-secondary text-[11px] text-[#C7D2E0]/75">Just now</p>
                </div>
                <span class="post-community-badge text-[11px] px-2.5 py-0.5 rounded-full bg-[#0A1026]/55 border border-[#D4B06A]/30 text-[#F0D79A]"></span>
            </div>
            <p class="post-body theme-text-secondary text-sm text-[#C7D2E0] leading-relaxed"></p>
            <div class="w-full h-[1px] bg-[#C7D2E0]/15"></div>
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-4">
                    <button type="button" class="like-btn theme-text-secondary inline-flex items-center gap-1.5 text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                        <span>&hearts;</span>
                        <span class="like-count font-semibold">0</span>
                        <span>Like</span>
                    </button>
                    <button type="button" class="reply-toggle-btn theme-text-secondary inline-flex items-center gap-1.5 text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                        <span>Reply</span>
                        <span class="reply-count text-[11px] opacity-80">(0)</span>
                    </button>
                </div>
                <button type="button" class="bookmark-btn theme-text-secondary inline-flex items-center gap-1 text-[#C7D2E0] hover:text-[#F0D79A] transition-colors cursor-pointer">
                    <span class="bookmark-label">Bookmark</span>
                </button>
            </div>
            <div class="reply-box hidden pt-2 space-y-2 border-t border-[#C7D2E0]/15">
                <div class="reply-items space-y-1.5 text-xs"></div>
                <form class="reply-form flex items-center gap-2 pt-1">
                    <input type="text" placeholder="Tulis balasan..."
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
        article.querySelector('.post-body').textContent = content;

        const badgeEl = article.querySelector('.post-community-badge');
        if (community) {
            badgeEl.textContent = community;
        } else {
            badgeEl.remove();
        }

        feedList.prepend(article);
        bindPostEvents(article);
        updateBookmarkBadge();
        applyFeedFilter();

        postContentInput.value = '';
        createPostForm.classList.add('hidden');
    });

    updateBookmarkBadge();
    applyFeedFilter();
});