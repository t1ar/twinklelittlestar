<x-app-layout active="messages">
    <script>
        window.__TWINKLE_MESSENGER_PAGE__ = @js([
            'initialConversations' => $initialConversations,
            'initialUnreadCount' => $initialUnreadCount,
            'initialConversationId' => $initialConversationId,
        ]);
    </script>

    <div class="max-w-6xl mx-auto px-2 sm:px-6 lg:px-8 py-3 sm:py-4"
         x-data
         x-init="$store.messenger.init()">
        @if ($deepLinkError)
            <div class="mb-3 rounded-xl bg-danger/10 border border-danger/40 px-4 py-2.5 text-xs text-danger">
                {{ $deepLinkError }}
            </div>
        @endif

        <div x-show="$store.messenger.globalError"
             x-transition.opacity.duration.150ms
             style="display: none;"
             class="mb-3 rounded-xl bg-danger/10 border border-danger/40 px-4 py-2.5 text-xs text-danger flex items-center justify-between gap-2">
            <span x-text="$store.messenger.globalError"></span>
            <button type="button" @click="$store.messenger.globalError = ''" class="text-danger hover:opacity-75 font-bold cursor-pointer">&times;</button>
        </div>

        <div class="panel-elevated rounded-2xl border border-hairline/20 overflow-hidden h-[calc(100dvh-6rem)] min-h-[480px] flex">
            <!-- Left Pane: Conversations -->
            <aside class="w-full md:w-80 lg:w-96 border-r border-hairline/20 flex flex-col bg-surface shrink-0"
                   :class="$store.messenger.activeConversationId ? 'hidden md:flex' : 'flex'">
                <div class="p-3.5 border-b border-hairline/15 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h1 class="text-base font-bold text-ink-strong tracking-tight">Messages</h1>
                            <span x-show="$store.messenger.unreadCount > 0"
                                  style="display: none;"
                                  x-text="$store.messenger.unreadCount > 99 ? '99+' : $store.messenger.unreadCount"
                                  class="px-1.5 py-0.5 rounded-full bg-accent text-accent-ink font-mono text-[10px] font-bold tabular-nums"></span>
                        </div>

                        <button type="button"
                                @click="$store.messenger.newDmOpen = !$store.messenger.newDmOpen"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>New DM</span>
                        </button>
                    </div>

                    <!-- New DM User Search -->
                    <div x-show="$store.messenger.newDmOpen"
                         x-transition.opacity.duration.150ms
                         style="display: none;"
                         class="p-2.5 rounded-xl bg-surface-alt border border-hairline/25 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Start Direct Message</span>
                            <button type="button" @click="$store.messenger.newDmOpen = false" class="text-xs text-ink-muted hover:text-ink-strong cursor-pointer">&times;</button>
                        </div>
                        <input type="search"
                               x-model="$store.messenger.userSearchQuery"
                               @input="$store.messenger.onUserSearchInput()"
                               placeholder="Search username or name..."
                               class="w-full rounded-lg bg-canvas border border-hairline/25 focus:border-accent focus:ring-accent text-xs text-ink-strong placeholder-ink-muted px-3 py-1.5">
                        <div class="max-h-44 overflow-y-auto space-y-1">
                            <template x-if="$store.messenger.userSearchLoading">
                                <p class="text-[11px] text-ink-muted px-2 py-1.5">Searching...</p>
                            </template>
                            <template x-for="u in $store.messenger.userSearchResults" :key="u.id">
                                <button type="button"
                                        @click="$store.messenger.openDirect(u.username)"
                                        class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg nav-hover-gold text-left transition-colors cursor-pointer">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <template x-if="u.avatar_url">
                                            <img :src="u.avatar_url" :alt="u.name" class="w-7 h-7 rounded-full object-cover shrink-0">
                                        </template>
                                        <template x-if="!u.avatar_url">
                                            <span class="w-7 h-7 rounded-full bg-accent/15 border border-accent/35 text-accent text-[11px] font-bold flex items-center justify-center shrink-0" x-text="u.initials"></span>
                                        </template>
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-ink-strong truncate" x-text="u.name"></p>
                                            <p class="font-mono text-[11px] text-ink-muted truncate" x-text="'u/' + u.username"></p>
                                        </div>
                                    </div>
                                    <span x-show="!u.allow_dms" class="text-[10px] font-mono text-ink-muted shrink-0">DMs off</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Filter Tabs + Search -->
                    <div class="flex items-center gap-1.5">
                        <button type="button"
                                @click="$store.messenger.filter = 'all'"
                                :class="$store.messenger.filter === 'all' ? 'bg-accent/15 text-accent border-accent/40 font-semibold' : 'bg-surface-alt text-ink-muted border-hairline/20'"
                                class="px-2.5 py-1 rounded-lg border text-xs transition-colors cursor-pointer">
                            All
                        </button>
                        <button type="button"
                                @click="$store.messenger.filter = 'direct'"
                                :class="$store.messenger.filter === 'direct' ? 'bg-accent/15 text-accent border-accent/40 font-semibold' : 'bg-surface-alt text-ink-muted border-hairline/20'"
                                class="px-2.5 py-1 rounded-lg border text-xs transition-colors cursor-pointer">
                            Direct
                        </button>
                        <button type="button"
                                @click="$store.messenger.filter = 'community'"
                                :class="$store.messenger.filter === 'community' ? 'bg-accent/15 text-accent border-accent/40 font-semibold' : 'bg-surface-alt text-ink-muted border-hairline/20'"
                                class="px-2.5 py-1 rounded-lg border text-xs transition-colors cursor-pointer">
                            Communities
                        </button>
                    </div>

                    <input type="search"
                           x-model="$store.messenger.conversationSearch"
                           placeholder="Filter conversations..."
                           class="w-full rounded-lg bg-surface-alt border border-hairline/20 focus:border-accent focus:ring-accent text-xs text-ink-strong placeholder-ink-muted px-3 py-1.5">
                </div>

                <!-- Conversation List -->
                <div class="flex-1 overflow-y-auto p-2 space-y-1">
                    <template x-if="$store.messenger.filteredConversations.length === 0">
                        <div class="py-10 px-4 text-center space-y-2">
                            <svg class="w-8 h-8 mx-auto text-ink-muted/60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
                            </svg>
                            <p class="text-xs text-ink-muted">No conversations yet. Start a DM or join a community!</p>
                        </div>
                    </template>

                    <template x-for="conv in $store.messenger.filteredConversations" :key="conv.id">
                        <button type="button"
                                @click="$store.messenger.selectConversation(conv.id)"
                                :class="$store.messenger.activeConversationId === conv.id ? 'bg-accent/15 border-accent/40' : 'border-transparent nav-hover-gold'"
                                class="w-full flex items-center gap-3 p-2.5 rounded-xl border text-left transition-colors cursor-pointer">
                            <template x-if="conv.avatar_url">
                                <img :src="conv.avatar_url"
                                     :alt="conv.title"
                                     :class="conv.type === 'community' ? 'rounded-lg' : 'rounded-full'"
                                     class="w-10 h-10 object-cover border border-hairline/25 shrink-0">
                            </template>
                            <template x-if="!conv.avatar_url">
                                <span :class="conv.type === 'community' ? 'rounded-lg' : 'rounded-full'"
                                      class="w-10 h-10 bg-surface-alt border border-hairline/25 text-accent text-xs font-bold flex items-center justify-center shrink-0"
                                      x-text="conv.initials"></span>
                            </template>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-ink-strong truncate" x-text="conv.title"></p>
                                    <span x-show="conv.last_message"
                                          class="font-mono text-[10px] text-ink-muted shrink-0 tabular-nums"
                                          x-text="conv.last_message?.created_at_human || ''"></span>
                                </div>
                                <div class="flex items-center justify-between gap-2 mt-0.5">
                                    <p class="text-[11px] text-ink-muted truncate"
                                       x-text="conv.last_message ? (conv.type === 'community' && !conv.last_message.is_deleted ? conv.last_message.sender_name + ': ' + conv.last_message.body_preview : conv.last_message.body_preview) : conv.subtitle"></p>
                                    <span x-show="conv.unread_count > 0"
                                          x-text="conv.unread_count > 99 ? '99+' : conv.unread_count"
                                          class="min-w-[18px] h-[18px] px-1 rounded-full bg-accent text-accent-ink font-mono text-[10px] font-bold flex items-center justify-center shrink-0 tabular-nums"></span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
            </aside>

            <!-- Right Pane: Active Thread -->
            <section class="flex-1 flex flex-col bg-canvas/30 min-w-0"
                     :class="$store.messenger.activeConversationId ? 'flex' : 'hidden md:flex'">
                <template x-if="!$store.messenger.activeConversation">
                    <div class="flex-1 flex flex-col items-center justify-center p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-surface-alt border border-hairline/25 flex items-center justify-center text-accent">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
                            </svg>
                        </div>
                        <h2 class="text-sm font-semibold text-ink-strong">Select a conversation</h2>
                        <p class="text-xs text-ink-muted max-w-xs">
                            Choose a direct message or community group chat from the left, or start a new DM.
                        </p>
                    </div>
                </template>

                <template x-if="$store.messenger.activeConversation">
                    <div class="flex-1 flex flex-col min-h-0">
                        <!-- Thread Header -->
                        <header class="px-4 py-3 border-b border-hairline/20 bg-surface flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <button type="button"
                                        @click="$store.messenger.activeConversationId = null"
                                        aria-label="Back to conversations"
                                        class="md:hidden min-w-[36px] min-h-[36px] flex items-center justify-center rounded-lg bg-surface-alt border border-hairline/25 text-ink-strong hover:text-accent cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>

                                <template x-if="$store.messenger.activeConversation.avatar_url">
                                    <img :src="$store.messenger.activeConversation.avatar_url"
                                         :alt="$store.messenger.activeConversation.title"
                                         :class="$store.messenger.activeConversation.type === 'community' ? 'rounded-lg' : 'rounded-full'"
                                         class="w-9 h-9 object-cover border border-hairline/25 shrink-0">
                                </template>
                                <template x-if="!$store.messenger.activeConversation.avatar_url">
                                    <span :class="$store.messenger.activeConversation.type === 'community' ? 'rounded-lg' : 'rounded-full'"
                                          class="w-9 h-9 bg-surface-alt border border-hairline/25 text-accent text-xs font-bold flex items-center justify-center shrink-0"
                                          x-text="$store.messenger.activeConversation.initials"></span>
                                </template>

                                <div class="min-w-0">
                                    <a :href="$store.messenger.activeConversation.url || '#'"
                                       class="block text-sm font-bold text-ink-strong hover:text-accent truncate transition-colors"
                                       x-text="$store.messenger.activeConversation.title"></a>
                                    <p class="font-mono text-[11px] text-ink-muted truncate"
                                       x-text="$store.messenger.activeConversation.subtitle"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <template x-if="$store.messenger.activeConversation.type === 'direct' && $store.messenger.activeConversation.other_user">
                                    <button type="button"
                                            @click="$store.messenger.toggleBlock($store.messenger.activeConversation.other_user.username, $store.messenger.activeConversation.other_user.is_blocked)"
                                            :class="$store.messenger.activeConversation.other_user.is_blocked ? 'bg-accent/15 text-accent border-accent/40' : 'bg-surface-alt text-danger border-hairline/25 hover:border-danger/40'"
                                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors cursor-pointer"
                                            x-text="$store.messenger.activeConversation.other_user.is_blocked ? 'Unblock' : 'Block'"></button>
                                </template>
                            </div>
                        </header>

                        <!-- Messages Feed -->
                        <div data-messenger-scroll class="flex-1 overflow-y-auto p-4 space-y-3">
                            <div x-show="$store.messenger.hasMore" class="text-center">
                                <button type="button"
                                        @click="$store.messenger.loadOlder()"
                                        :disabled="$store.messenger.loadingOlder"
                                        class="px-3 py-1.5 rounded-lg bg-surface-alt border border-hairline/25 text-xs font-medium text-accent nav-hover-gold cursor-pointer disabled:opacity-50"
                                        x-text="$store.messenger.loadingOlder ? 'Loading...' : 'Load older messages'"></button>
                            </div>

                            <template x-if="$store.messenger.loadingMessages">
                                <div class="space-y-3 py-4">
                                    <div class="h-10 w-2/3 rounded-xl bg-surface-alt/70 animate-pulse"></div>
                                    <div class="h-10 w-1/2 rounded-xl bg-surface-alt/70 animate-pulse ml-auto"></div>
                                    <div class="h-10 w-3/4 rounded-xl bg-surface-alt/70 animate-pulse"></div>
                                </div>
                            </template>

                            <template x-if="!$store.messenger.loadingMessages && $store.messenger.messages.length === 0">
                                <div class="py-12 text-center text-xs text-ink-muted">
                                    No messages yet. Say hello!
                                </div>
                            </template>

                            <template x-for="msg in $store.messenger.messages" :key="msg.id">
                                <div class="group flex items-start gap-2.5"
                                     :class="msg.is_own ? 'flex-row-reverse' : ''">
                                    <template x-if="msg.sender.avatar_url">
                                        <img :src="msg.sender.avatar_url" :alt="msg.sender.name" class="w-8 h-8 rounded-full object-cover border border-hairline/20 shrink-0 mt-0.5">
                                    </template>
                                    <template x-if="!msg.sender.avatar_url">
                                        <span class="w-8 h-8 rounded-full bg-surface-alt border border-hairline/25 text-accent text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5"
                                              x-text="msg.sender.initials"></span>
                                    </template>

                                    <div class="max-w-[78%] sm:max-w-[70%] space-y-1"
                                         :class="msg.is_own ? 'items-end flex flex-col' : ''">
                                        <div class="flex items-center gap-1.5 flex-wrap"
                                             :class="msg.is_own ? 'flex-row-reverse' : ''">
                                            <a :href="msg.sender.profile_url || '#'"
                                               class="text-[11px] font-semibold text-ink-strong hover:text-accent transition-colors"
                                               x-text="msg.sender.name"></a>
                                            <template x-if="msg.sender.role_badge">
                                                <span class="px-1.5 py-0.5 text-[9px] font-semibold uppercase rounded border"
                                                      :class="$store.messenger.roleBadgeClass(msg.sender.role_badge.color)"
                                                      x-text="msg.sender.role_badge.name"></span>
                                            </template>
                                            <span class="font-mono text-[10px] text-ink-muted tabular-nums" :title="$store.messenger.formatMessageFullTime(msg)" x-text="$store.messenger.formatMessageTime(msg)"></span>
                                        </div>

                                        <div class="flex items-center gap-1.5"
                                             :class="msg.is_own ? 'flex-row-reverse' : ''">
                                            <div class="px-3.5 py-2 rounded-2xl text-sm leading-relaxed border"
                                                 :class="msg.is_deleted
                                                    ? 'bg-surface-alt/50 border-hairline/15 text-ink-muted italic'
                                                    : (msg.is_own ? 'bg-accent/15 border-accent/35 text-ink-strong' : 'bg-surface border-hairline/20 text-ink')">
                                                <p class="whitespace-pre-wrap break-words"
                                                   x-text="msg.is_deleted ? msg.placeholder : msg.body"></p>
                                            </div>

                                            <button type="button"
                                                    x-show="msg.can_delete && !msg.is_deleted"
                                                    @click="$store.messenger.deleteMessage(msg.id)"
                                                    title="Delete message"
                                                    aria-label="Delete message"
                                                    class="opacity-0 group-hover:opacity-100 focus:opacity-100 p-1.5 rounded-lg text-ink-muted hover:text-danger hover:bg-danger/10 transition-opacity cursor-pointer shrink-0">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Composer Footer -->
                        <footer class="p-3 border-t border-hairline/20 bg-surface">
                            <template x-if="!$store.messenger.sendStatus.allowed">
                                <div class="px-3.5 py-2.5 rounded-xl bg-surface-alt border border-hairline/25 text-xs text-ink-muted text-center"
                                     x-text="$store.messenger.sendStatus.reason"></div>
                            </template>

                            <template x-if="$store.messenger.sendStatus.allowed">
                                <form @submit.prevent="$store.messenger.sendMessage()" class="space-y-2">
                                    <p x-show="$store.messenger.composerError"
                                       x-text="$store.messenger.composerError"
                                       class="text-xs text-danger"></p>

                                    <div class="flex items-end gap-2">
                                        <textarea x-model="$store.messenger.composerBody"
                                                  @keydown.enter.prevent="if (!$event.shiftKey) { $store.messenger.sendMessage(); }"
                                                  rows="1"
                                                  maxlength="2000"
                                                  placeholder="Write a message... (Enter to send, Shift+Enter for newline)"
                                                  class="flex-1 resize-none rounded-xl bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-sm text-ink-strong placeholder-ink-muted px-3.5 py-2.5 max-h-32"></textarea>

                                        <button type="submit"
                                                :disabled="$store.messenger.sending || !$store.messenger.composerBody.trim()"
                                                class="min-h-[44px] px-4 py-2 rounded-xl bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow disabled:opacity-50 cursor-pointer shrink-0">
                                            Send
                                        </button>
                                    </div>

                                    <div x-show="$store.messenger.composerBody.length > 1600"
                                         class="text-right font-mono text-[10px] text-ink-muted tabular-nums"
                                         x-text="$store.messenger.composerBody.length + ' / 2000'"></div>
                                </form>
                            </template>
                        </footer>
                    </div>
                </template>
            </section>
        </div>
    </div>
</x-app-layout>
