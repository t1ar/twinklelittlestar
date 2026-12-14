function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function roleBadgeClasses(color) {
    switch (color) {
        case 'gold':
            return 'bg-accent/15 text-accent border-accent/40';
        case 'sky':
            return 'badge-role-sky bg-sky-500/15 text-sky-300 border-sky-400/40';
        case 'emerald':
            return 'badge-role-emerald bg-emerald-500/15 text-emerald-300 border-emerald-400/40';
        case 'rose':
            return 'badge-role-rose bg-rose-500/15 text-rose-300 border-rose-400/40';
        case 'purple':
            return 'badge-role-purple bg-purple-500/15 text-purple-300 border-purple-400/40';
        case 'amber':
            return 'badge-role-amber bg-amber-500/15 text-amber-300 border-amber-400/40';
        case 'indigo':
            return 'badge-role-indigo bg-indigo-500/15 text-indigo-300 border-indigo-400/40';
        default:
            return 'bg-surface-alt text-ink-muted border-hairline/30';
    }
}

const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

function formatMessageTime(iso, fallback = '') {
    if (!iso) {
        return fallback;
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return fallback;
    }

    const hh = String(date.getHours()).padStart(2, '0');
    const mm = String(date.getMinutes()).padStart(2, '0');
    const now = new Date();

    const sameDay =
        date.getFullYear() === now.getFullYear() &&
        date.getMonth() === now.getMonth() &&
        date.getDate() === now.getDate();

    if (sameDay) {
        return `${hh}:${mm}`;
    }

    const month = SHORT_MONTHS[date.getMonth()];
    const day = date.getDate();

    if (date.getFullYear() === now.getFullYear()) {
        return `${month} ${day}, ${hh}:${mm}`;
    }

    return `${month} ${day}, ${date.getFullYear()}, ${hh}:${mm}`;
}

function formatMessageFullTime(iso) {
    if (!iso) {
        return '';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '';
    }
    return date.toLocaleString();
}

export function registerMessengerStore(Alpine) {
    const cfg = window.__TWINKLE_MESSENGER__ || null;

    Alpine.store('messenger', {
        enabled: Boolean(cfg),
        isMessagesPage: Boolean(cfg?.isMessagesPage),
        unreadCount: Number(cfg?.initialUnreadCount || 0),
        conversations: Array.isArray(cfg?.initialConversations) ? cfg.initialConversations : [],
        activeConversationId: cfg?.initialConversationId ? Number(cfg.initialConversationId) : null,
        messages: [],
        hasMore: false,
        sendStatus: { allowed: true, reason: null },
        canModerate: false,
        serverTime: null,

        drawerOpen: false,
        drawerMinimized: false,
        newDmOpen: false,
        userSearchQuery: '',
        userSearchResults: [],
        userSearchLoading: false,

        filter: 'all',
        conversationSearch: '',
        composerBody: '',
        composerError: '',
        globalError: '',
        loadingConversations: false,
        loadingMessages: false,
        loadingOlder: false,
        sending: false,

        _initialized: false,
        _summaryTimer: null,
        _threadTimer: null,
        _searchDebounce: null,
        _pollingThread: false,

        init() {
            if (!this.enabled || this._initialized) {
                return;
            }
            this._initialized = true;

            if (this.isMessagesPage && this.activeConversationId) {
                this.selectConversation(this.activeConversationId);
            }

            this._summaryTimer = setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.refreshSummary();
                }
            }, 30000);

            this._threadTimer = setInterval(() => {
                if (
                    document.visibilityState === 'visible' &&
                    this.activeConversationId &&
                    (this.isMessagesPage || (this.drawerOpen && !this.drawerMinimized))
                ) {
                    this.pollActiveThread();
                }
            }, 3500);

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState !== 'visible') {
                    return;
                }
                this.refreshSummary();
                if (
                    this.activeConversationId &&
                    (this.isMessagesPage || (this.drawerOpen && !this.drawerMinimized))
                ) {
                    this.pollActiveThread();
                }
            });
        },

        roleBadgeClass(color) {
            return roleBadgeClasses(color);
        },

        formatMessageTime(msg) {
            return formatMessageTime(msg?.created_at_iso, msg?.created_at_human || '');
        },

        formatMessageFullTime(msg) {
            return formatMessageFullTime(msg?.created_at_iso);
        },

        get activeConversation() {
            if (!this.activeConversationId) {
                return null;
            }
            return this.conversations.find((c) => c.id === this.activeConversationId) || null;
        },

        get filteredConversations() {
            const q = this.conversationSearch.trim().toLowerCase();
            return this.conversations.filter((c) => {
                if (this.filter === 'direct' && c.type !== 'direct') {
                    return false;
                }
                if (this.filter === 'community' && c.type !== 'community') {
                    return false;
                }
                if (q !== '') {
                    const hay = `${c.title || ''} ${c.subtitle || ''}`.toLowerCase();
                    if (!hay.includes(q)) {
                        return false;
                    }
                }
                return true;
            });
        },

        isMobileViewport() {
            return Boolean(window.matchMedia && window.matchMedia('(max-width: 639px)').matches);
        },

        openDrawer() {
            if (!this.enabled) {
                return;
            }
            if (this.isMessagesPage) {
                return;
            }
            if (this.isMobileViewport() && cfg?.endpoints?.messagesIndex) {
                window.location.href = cfg.endpoints.messagesIndex;
                return;
            }
            this.drawerOpen = true;
            this.drawerMinimized = false;
            if (this.conversations.length === 0) {
                this.loadConversations();
            } else {
                this.refreshSummary();
            }
        },

        closeDrawer() {
            this.drawerOpen = false;
            this.newDmOpen = false;
        },

        toggleDrawer() {
            if (this.isMessagesPage) {
                return;
            }
            if (this.drawerOpen) {
                this.closeDrawer();
            } else {
                this.openDrawer();
            }
        },

        toggleMinimize() {
            this.drawerMinimized = !this.drawerMinimized;
        },

        async refreshSummary() {
            if (!cfg?.endpoints?.summary) {
                return;
            }
            try {
                const res = await fetch(cfg.endpoints.summary, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                if (typeof data.unread_count === 'number') {
                    this.unreadCount = data.unread_count;
                }
                if (Array.isArray(data.conversations)) {
                    this.mergeConversations(data.conversations);
                }
            } catch {
                // Ignore transient network errors
            }
        },

        async loadConversations() {
            if (!cfg?.endpoints?.conversations) {
                return;
            }
            this.loadingConversations = true;
            try {
                const res = await fetch(cfg.endpoints.conversations, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                if (Array.isArray(data.conversations)) {
                    this.conversations = data.conversations;
                }
                if (typeof data.unread_count === 'number') {
                    this.unreadCount = data.unread_count;
                }
            } catch {
                // Ignore transient errors
            } finally {
                this.loadingConversations = false;
            }
        },

        mergeConversations(incoming) {
            const activeId = this.activeConversationId;
            const prevActive = activeId ? this.conversations.find((c) => c.id === activeId) : null;
            this.conversations = incoming.map((item) => {
                if (item.id === activeId && prevActive && (this.isMessagesPage || (this.drawerOpen && !this.drawerMinimized))) {
                    return { ...item, unread_count: 0 };
                }
                return item;
            });
            this.recalculateUnread();
        },

        recalculateUnread() {
            this.unreadCount = this.conversations.reduce(
                (sum, c) => sum + Number(c.unread_count || 0),
                0,
            );
        },

        upsertConversation(conv) {
            if (!conv || !conv.id) {
                return;
            }
            const idx = this.conversations.findIndex((c) => c.id === conv.id);
            if (idx === -1) {
                this.conversations = [conv, ...this.conversations];
            } else {
                const updated = [...this.conversations];
                updated[idx] = { ...updated[idx], ...conv };
                this.conversations = updated;
            }
        },

        async selectConversation(id) {
            const targetId = Number(id);
            if (!targetId) {
                return;
            }
            this.activeConversationId = targetId;
            this.composerError = '';
            this.globalError = '';
            this.newDmOpen = false;
            this.loadingMessages = true;
            this.messages = [];
            this.hasMore = false;

            const url = cfg.endpoints.conversationMessages.replace('__ID__', String(targetId));
            try {
                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    this.globalError = err.message || 'Unable to open conversation.';
                    return;
                }
                const data = await res.json();
                if (data.conversation) {
                    this.upsertConversation({ ...data.conversation, unread_count: 0 });
                }
                this.messages = Array.isArray(data.messages) ? data.messages : [];
                this.hasMore = Boolean(data.has_more);
                this.sendStatus = data.send_status || { allowed: true, reason: null };
                this.canModerate = Boolean(data.can_moderate);
                this.serverTime = data.server_time || null;

                if (typeof data.unread_count === 'number') {
                    this.unreadCount = data.unread_count;
                } else {
                    this.recalculateUnread();
                }

                this.scrollToBottom();
            } catch {
                this.globalError = 'Failed to load messages.';
            } finally {
                this.loadingMessages = false;
            }
        },

        async loadOlder() {
            if (this.loadingOlder || !this.hasMore || !this.activeConversationId || this.messages.length === 0) {
                return;
            }
            const firstId = this.messages[0].id;
            const scrollers = this.getScrollContainers();
            const prevHeights = scrollers.map((el) => el.scrollHeight);

            this.loadingOlder = true;
            const base = cfg.endpoints.conversationMessages.replace('__ID__', String(this.activeConversationId));
            try {
                const res = await fetch(`${base}?before_id=${encodeURIComponent(firstId)}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                const older = Array.isArray(data.messages) ? data.messages : [];
                const existingIds = new Set(this.messages.map((m) => m.id));
                const filtered = older.filter((m) => !existingIds.has(m.id));
                this.messages = [...filtered, ...this.messages];
                this.hasMore = Boolean(data.has_more);

                queueMicrotask(() => {
                    requestAnimationFrame(() => {
                        scrollers.forEach((el, idx) => {
                            const diff = el.scrollHeight - (prevHeights[idx] || 0);
                            if (diff > 0) {
                                el.scrollTop += diff;
                            }
                        });
                    });
                });
            } catch {
                // Ignore transient errors
            } finally {
                this.loadingOlder = false;
            }
        },

        async pollActiveThread() {
            if (this._pollingThread || !this.activeConversationId || this.loadingMessages) {
                return;
            }
            this._pollingThread = true;

            const lastId = this.messages.length > 0 ? this.messages[this.messages.length - 1].id : 0;
            const base = cfg.endpoints.conversationMessages.replace('__ID__', String(this.activeConversationId));
            const params = new URLSearchParams({ after_id: String(lastId) });
            if (this.serverTime) {
                params.set('since', this.serverTime);
            }

            const wasNearBottom = this.isNearBottom();

            try {
                const res = await fetch(`${base}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();

                if (Array.isArray(data.deleted_updates) && data.deleted_updates.length > 0) {
                    const updatesById = new Map(data.deleted_updates.map((u) => [u.id, u]));
                    this.messages = this.messages.map((m) => {
                        const upd = updatesById.get(m.id);
                        if (!upd) {
                            return m;
                        }
                        return {
                            ...m,
                            body: '',
                            is_deleted: true,
                            deleted_by_mod: Boolean(upd.deleted_by_mod),
                            placeholder: upd.placeholder || 'Message deleted',
                            can_delete: false,
                        };
                    });
                }

                if (Array.isArray(data.messages) && data.messages.length > 0) {
                    const existingIds = new Set(this.messages.map((m) => m.id));
                    const fresh = data.messages.filter((m) => !existingIds.has(m.id));
                    if (fresh.length > 0) {
                        this.messages = [...this.messages, ...fresh];
                        const latest = fresh[fresh.length - 1];
                        this.updateConversationPreview(this.activeConversationId, latest);
                        if (wasNearBottom) {
                            this.scrollToBottom();
                        }
                    }
                }

                if (data.send_status) {
                    this.sendStatus = data.send_status;
                }
                if (data.server_time) {
                    this.serverTime = data.server_time;
                }
            } catch {
                // Ignore transient errors
            } finally {
                this._pollingThread = false;
            }
        },

        async sendMessage() {
            if (this.sending || !this.activeConversationId) {
                return;
            }
            const trimmed = this.composerBody.trim();
            if (trimmed === '') {
                return;
            }

            this.sending = true;
            this.composerError = '';
            const url = cfg.endpoints.conversationStore.replace('__ID__', String(this.activeConversationId));

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ body: trimmed }),
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.composerError =
                        data?.errors?.body?.[0] ||
                        data?.message ||
                        'Could not send message.';
                    if (res.status === 403) {
                        this.sendStatus = { allowed: false, reason: this.composerError };
                    }
                    return;
                }

                this.composerBody = '';
                if (data.message) {
                    const exists = this.messages.some((m) => m.id === data.message.id);
                    if (!exists) {
                        this.messages = [...this.messages, data.message];
                    }
                    this.updateConversationPreview(this.activeConversationId, data.message);
                }
                if (data.server_time) {
                    this.serverTime = data.server_time;
                }
                this.scrollToBottom();
            } catch {
                this.composerError = 'Network error. Please try again.';
            } finally {
                this.sending = false;
            }
        },

        async deleteMessage(messageId) {
            const url = cfg.endpoints.deleteMessage.replace('__ID__', String(messageId));
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                if (data.message) {
                    this.messages = this.messages.map((m) => (m.id === data.message.id ? data.message : m));
                }
            } catch {
                // Ignore transient errors
            }
        },

        async openDirect(username) {
            if (!username || !cfg?.endpoints?.startDirect) {
                return;
            }
            this.globalError = '';
            const clean = String(username).replace(/^@/, '');
            if (!this.isMessagesPage && this.isMobileViewport() && cfg?.endpoints?.messagesIndex) {
                window.location.href = `${cfg.endpoints.messagesIndex}?user=${encodeURIComponent(clean)}`;
                return;
            }
            const url = cfg.endpoints.startDirect.replace('__USERNAME__', encodeURIComponent(clean));

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    this.globalError = data.message || 'Unable to start direct message.';
                    if (!this.isMessagesPage) {
                        this.openDrawer();
                    }
                    return;
                }

                if (data.conversation) {
                    this.upsertConversation(data.conversation);
                    if (!this.isMessagesPage) {
                        this.openDrawer();
                    }
                    await this.selectConversation(data.conversation.id);
                }
            } catch {
                this.globalError = 'Network error starting conversation.';
            }
        },

        async openCommunity(slug) {
            if (!slug || !cfg?.endpoints?.openCommunity) {
                return;
            }
            this.globalError = '';
            if (!this.isMessagesPage && this.isMobileViewport() && cfg?.endpoints?.messagesIndex) {
                window.location.href = `${cfg.endpoints.messagesIndex}?community=${encodeURIComponent(slug)}`;
                return;
            }
            const url = cfg.endpoints.openCommunity.replace('__SLUG__', encodeURIComponent(slug));

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    this.globalError = data.message || 'Unable to open community chat.';
                    if (!this.isMessagesPage) {
                        this.openDrawer();
                    }
                    return;
                }

                if (data.conversation) {
                    this.upsertConversation(data.conversation);
                    if (!this.isMessagesPage) {
                        this.openDrawer();
                    }
                    await this.selectConversation(data.conversation.id);
                }
            } catch {
                this.globalError = 'Network error opening community chat.';
            }
        },

        onUserSearchInput() {
            clearTimeout(this._searchDebounce);
            const q = this.userSearchQuery.trim();
            if (q === '') {
                this.userSearchResults = [];
                return;
            }
            this._searchDebounce = setTimeout(() => this.searchUsers(q), 220);
        },

        async searchUsers(q) {
            if (!cfg?.endpoints?.searchUsers) {
                return;
            }
            this.userSearchLoading = true;
            try {
                const res = await fetch(`${cfg.endpoints.searchUsers}?q=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                this.userSearchResults = Array.isArray(data.users) ? data.users : [];
            } catch {
                // Ignore
            } finally {
                this.userSearchLoading = false;
            }
        },

        async toggleBlock(username, currentlyBlocked) {
            if (!username || !cfg?.endpoints?.blockUser) {
                return;
            }
            const clean = String(username).replace(/^@/, '');
            const url = cfg.endpoints.blockUser.replace('__USERNAME__', encodeURIComponent(clean));

            try {
                const res = await fetch(url, {
                    method: currentlyBlocked ? 'DELETE' : 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                if (!res.ok) {
                    return;
                }
                if (this.activeConversationId) {
                    await this.selectConversation(this.activeConversationId);
                    await this.refreshSummary();
                }
            } catch {
                // Ignore
            }
        },

        updateConversationPreview(conversationId, message) {
            const idx = this.conversations.findIndex((c) => c.id === conversationId);
            if (idx === -1) {
                return;
            }
            const current = this.conversations[idx];
            const preview = message.is_deleted
                ? message.placeholder
                : String(message.body || '').replace(/\s+/g, ' ').trim().slice(0, 70);

            const updated = {
                ...current,
                unread_count: 0,
                last_message_at: message.created_at_iso,
                last_message_at_ts: Math.floor(Date.now() / 1000),
                last_message: {
                    id: message.id,
                    body_preview: preview,
                    sender_name: message.sender?.name || 'User',
                    is_deleted: Boolean(message.is_deleted),
                    created_at_iso: message.created_at_iso,
                    created_at_human: 'just now',
                },
            };

            const rest = this.conversations.filter((c) => c.id !== conversationId);
            this.conversations = [updated, ...rest];
            this.recalculateUnread();
        },

        getScrollContainers() {
            return Array.from(document.querySelectorAll('[data-messenger-scroll]'));
        },

        isNearBottom() {
            const containers = this.getScrollContainers();
            if (containers.length === 0) {
                return true;
            }
            return containers.some((el) => el.scrollHeight - el.scrollTop - el.clientHeight < 100);
        },

        scrollToBottom() {
            queueMicrotask(() => {
                requestAnimationFrame(() => {
                    for (const el of this.getScrollContainers()) {
                        el.scrollTop = el.scrollHeight;
                    }
                });
            });
        },
    });
}
