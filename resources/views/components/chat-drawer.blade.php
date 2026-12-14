@props(['initialUnread' => 0])

<div x-data x-init="$store.messenger.init()">
    <!-- Pinned Bottom-Right Circular Chat Launcher (Mobile -> /messages, Desktop -> Drawer) -->
    <a href="{{ route('messages.index') }}"
       aria-label="Open messages"
       class="sm:hidden fixed bottom-4 right-4 z-40 w-14 h-14 rounded-full panel-elevated bg-surface border border-accent/40 hover:border-accent text-accent nav-hover-gold shadow-2xl flex items-center justify-center transition-transform active:-translate-y-px">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
        </svg>
        <span x-show="$store.messenger.unreadCount > 0"
              x-text="$store.messenger.unreadCount > 99 ? '99+' : $store.messenger.unreadCount"
              style="{{ $initialUnread > 0 ? '' : 'display: none;' }}"
              class="absolute -top-1 -right-1 min-w-[20px] h-[20px] px-1.5 rounded-full bg-accent text-accent-ink font-mono text-[10px] font-bold flex items-center justify-center leading-none tabular-nums shadow">
            {{ $initialUnread > 99 ? '99+' : $initialUnread }}
        </span>
    </a>

    <button type="button"
            x-show="!$store.messenger.drawerOpen"
            x-transition.opacity.duration.150ms
            @click="$store.messenger.openDrawer()"
            aria-label="Open messages"
            class="hidden sm:flex fixed bottom-5 right-5 z-40 w-14 h-14 rounded-full panel-elevated bg-surface border border-accent/40 hover:border-accent text-accent nav-hover-gold shadow-2xl items-center justify-center cursor-pointer transition-transform active:-translate-y-px">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
        </svg>
        <span x-show="$store.messenger.unreadCount > 0"
              x-text="$store.messenger.unreadCount > 99 ? '99+' : $store.messenger.unreadCount"
              style="{{ $initialUnread > 0 ? '' : 'display: none;' }}"
              class="absolute -top-1 -right-1 min-w-[20px] h-[20px] px-1.5 rounded-full bg-accent text-accent-ink font-mono text-[10px] font-bold flex items-center justify-center leading-none tabular-nums shadow">
            {{ $initialUnread > 99 ? '99+' : $initialUnread }}
        </span>
    </button>

    <!-- Floating Chat Drawer (Desktop / Tablet) -->
    <div x-show="$store.messenger.drawerOpen"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-120"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         style="display: none;"
         role="dialog"
         aria-label="Messages drawer"
         class="hidden sm:flex fixed bottom-0 right-5 z-40 panel-elevated rounded-t-2xl border border-b-0 border-hairline/30 shadow-2xl flex-col overflow-hidden"
         :class="$store.messenger.drawerMinimized ? 'w-72' : 'w-[min(92vw,680px)] h-[min(78dvh,500px)]'">

    <!-- Drawer Header -->
    <div class="px-3.5 py-2.5 bg-surface border-b border-hairline/20 flex items-center justify-between gap-2 shrink-0">
        <button type="button"
                @click="$store.messenger.toggleMinimize()"
                class="flex items-center gap-2 text-left min-w-0 cursor-pointer">
            <svg class="w-4 h-4 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l1.4-3.7A8 8 0 1120 12a8 8 0 01-11.3 7.3L4 20z"/>
            </svg>
            <span class="text-xs font-bold text-ink-strong truncate">Messages</span>
            <span x-show="$store.messenger.unreadCount > 0"
                  x-text="$store.messenger.unreadCount > 99 ? '99+' : $store.messenger.unreadCount"
                  class="px-1.5 py-0.5 rounded-full bg-accent text-accent-ink font-mono text-[10px] font-bold tabular-nums"></span>
        </button>

        <div class="flex items-center gap-1 shrink-0">
            <a href="{{ route('messages.index') }}"
               title="Open full Messages page"
               aria-label="Open full Messages page"
               class="p-1.5 rounded-lg text-ink-muted hover:text-accent nav-hover-gold transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>
                </svg>
            </a>
            <button type="button"
                    @click="$store.messenger.toggleMinimize()"
                    :aria-label="$store.messenger.drawerMinimized ? 'Expand drawer' : 'Minimize drawer'"
                    class="p-1.5 rounded-lg text-ink-muted hover:text-accent nav-hover-gold transition-colors cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" :d="$store.messenger.drawerMinimized ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'"/>
                </svg>
            </button>
            <button type="button"
                    @click="$store.messenger.closeDrawer()"
                    aria-label="Close messages drawer"
                    class="p-1.5 rounded-lg text-ink-muted hover:text-danger transition-colors cursor-pointer text-sm leading-none font-bold">
                &times;
            </button>
        </div>
    </div>

    <!-- Drawer Body -->
    <div x-show="!$store.messenger.drawerMinimized" class="flex-1 flex min-h-0 bg-canvas/40">
        <!-- Compact Conversation List -->
        <div class="w-full sm:w-56 border-r border-hairline/20 bg-surface flex flex-col shrink-0"
             :class="$store.messenger.activeConversationId ? 'hidden sm:flex' : 'flex'">
            <div class="p-2 border-b border-hairline/15 flex items-center justify-between gap-1.5">
                <input type="search"
                       x-model="$store.messenger.conversationSearch"
                       placeholder="Filter..."
                       class="w-full rounded-lg bg-surface-alt border border-hairline/20 focus:border-accent focus:ring-accent text-[11px] text-ink-strong placeholder-ink-muted px-2.5 py-1">
                <button type="button"
                        @click="$store.messenger.newDmOpen = !$store.messenger.newDmOpen"
                        title="New Direct Message"
                        class="p-1.5 rounded-lg bg-accent text-accent-ink hover:bg-accent-soft shrink-0 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                </button>
            </div>

            <div x-show="$store.messenger.newDmOpen" style="display: none;" class="p-2 border-b border-hairline/15 bg-surface-alt space-y-1.5">
                <input type="search"
                       x-model="$store.messenger.userSearchQuery"
                       @input="$store.messenger.onUserSearchInput()"
                       placeholder="Find user..."
                       class="w-full rounded-lg bg-canvas border border-hairline/25 text-[11px] text-ink-strong px-2.5 py-1">
                <div class="max-h-32 overflow-y-auto space-y-0.5">
                    <template x-for="u in $store.messenger.userSearchResults" :key="u.id">
                        <button type="button"
                                @click="$store.messenger.openDirect(u.username)"
                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg nav-hover-gold text-left cursor-pointer">
                            <span class="w-5 h-5 rounded-full bg-accent/15 text-accent text-[10px] font-bold flex items-center justify-center shrink-0" x-text="u.initials"></span>
                            <span class="text-[11px] font-medium text-ink-strong truncate" x-text="u.name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-1.5 space-y-1">
                <template x-if="$store.messenger.filteredConversations.length === 0">
                    <p class="text-[11px] text-ink-muted text-center py-6 px-2">No chats yet.</p>
                </template>
                <template x-for="conv in $store.messenger.filteredConversations" :key="conv.id">
                    <button type="button"
                            @click="$store.messenger.selectConversation(conv.id)"
                            :class="$store.messenger.activeConversationId === conv.id ? 'bg-accent/15 border-accent/40' : 'border-transparent nav-hover-gold'"
                            class="w-full flex items-center gap-2 p-2 rounded-lg border text-left transition-colors cursor-pointer">
                        <template x-if="conv.avatar_url">
                            <img :src="conv.avatar_url" :alt="conv.title" :class="conv.type === 'community' ? 'rounded-md' : 'rounded-full'" class="w-7 h-7 object-cover shrink-0">
                        </template>
                        <template x-if="!conv.avatar_url">
                            <span :class="conv.type === 'community' ? 'rounded-md' : 'rounded-full'" class="w-7 h-7 bg-surface-alt text-accent text-[10px] font-bold flex items-center justify-center shrink-0" x-text="conv.initials"></span>
                        </template>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-semibold text-ink-strong truncate" x-text="conv.title"></span>
                                <span x-show="conv.unread_count > 0"
                                      x-text="conv.unread_count"
                                      class="min-w-[16px] h-[16px] px-1 rounded-full bg-accent text-accent-ink font-mono text-[9px] font-bold flex items-center justify-center shrink-0"></span>
                            </div>
                            <p class="text-[10px] text-ink-muted truncate" x-text="conv.last_message ? conv.last_message.body_preview : conv.subtitle"></p>
                        </div>
                    </button>
                </template>
            </div>
        </div>

        <!-- Drawer Thread -->
        <div class="flex-1 flex flex-col min-w-0"
             :class="$store.messenger.activeConversationId ? 'flex' : 'hidden sm:flex'">
            <div x-show="$store.messenger.globalError" style="display: none;" class="m-2 px-3 py-2 rounded-lg bg-danger/10 border border-danger/40 text-[11px] text-danger" x-text="$store.messenger.globalError"></div>

            <template x-if="!$store.messenger.activeConversation">
                <div class="flex-1 flex items-center justify-center p-4 text-center text-xs text-ink-muted">
                    Select a thread or start a new DM.
                </div>
            </template>

            <template x-if="$store.messenger.activeConversation">
                <div class="flex-1 flex flex-col min-h-0">
                    <div class="px-3 py-2 border-b border-hairline/20 bg-surface flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <button type="button"
                                    @click="$store.messenger.activeConversationId = null"
                                    class="sm:hidden p-1 rounded text-ink-strong hover:text-accent cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <a :href="$store.messenger.activeConversation.url || '#'"
                               class="text-xs font-bold text-ink-strong hover:text-accent truncate"
                               x-text="$store.messenger.activeConversation.title"></a>
                        </div>

                        <template x-if="$store.messenger.activeConversation.type === 'direct' && $store.messenger.activeConversation.other_user">
                            <button type="button"
                                    @click="$store.messenger.toggleBlock($store.messenger.activeConversation.other_user.username, $store.messenger.activeConversation.other_user.is_blocked)"
                                    class="text-[11px] font-semibold text-danger hover:underline cursor-pointer shrink-0"
                                    x-text="$store.messenger.activeConversation.other_user.is_blocked ? 'Unblock' : 'Block'"></button>
                        </template>
                    </div>

                    <div data-messenger-scroll class="flex-1 overflow-y-auto p-3 space-y-2.5">
                        <div x-show="$store.messenger.hasMore" class="text-center">
                            <button type="button" @click="$store.messenger.loadOlder()" class="text-[11px] text-accent hover:underline cursor-pointer">Load older</button>
                        </div>

                        <template x-for="msg in $store.messenger.messages" :key="msg.id">
                            <div class="group flex items-start gap-2" :class="msg.is_own ? 'flex-row-reverse' : ''">
                                <div class="max-w-[82%] space-y-0.5" :class="msg.is_own ? 'items-end flex flex-col' : ''">
                                    <div class="flex items-center gap-1.5 text-[10px]" :class="msg.is_own ? 'flex-row-reverse' : ''">
                                        <span class="font-semibold text-ink-strong" x-text="msg.sender.name"></span>
                                        <span class="font-mono text-ink-muted" :title="$store.messenger.formatMessageFullTime(msg)" x-text="$store.messenger.formatMessageTime(msg)"></span>
                                    </div>
                                    <div class="flex items-center gap-1" :class="msg.is_own ? 'flex-row-reverse' : ''">
                                        <div class="px-2.5 py-1.5 rounded-xl text-xs border"
                                             :class="msg.is_deleted
                                                ? 'bg-surface-alt/50 border-hairline/15 text-ink-muted italic'
                                                : (msg.is_own ? 'bg-accent/15 border-accent/35 text-ink-strong' : 'bg-surface border-hairline/20 text-ink')">
                                            <p class="whitespace-pre-wrap break-words" x-text="msg.is_deleted ? msg.placeholder : msg.body"></p>
                                        </div>
                                        <button type="button"
                                                x-show="msg.can_delete && !msg.is_deleted"
                                                @click="$store.messenger.deleteMessage(msg.id)"
                                                aria-label="Delete message"
                                                class="opacity-0 group-hover:opacity-100 p-1 text-ink-muted hover:text-danger cursor-pointer">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="p-2 border-t border-hairline/20 bg-surface">
                        <template x-if="!$store.messenger.sendStatus.allowed">
                            <p class="text-[11px] text-ink-muted text-center py-1" x-text="$store.messenger.sendStatus.reason"></p>
                        </template>
                        <template x-if="$store.messenger.sendStatus.allowed">
                            <form @submit.prevent="$store.messenger.sendMessage()" class="space-y-1">
                                <p x-show="$store.messenger.composerError" x-text="$store.messenger.composerError" class="text-[11px] text-danger"></p>
                                <div class="flex items-end gap-1.5">
                                    <textarea x-model="$store.messenger.composerBody"
                                              @keydown.enter.prevent="if (!$event.shiftKey) { $store.messenger.sendMessage(); }"
                                              rows="1"
                                              maxlength="2000"
                                              placeholder="Message..."
                                              class="flex-1 resize-none rounded-lg bg-surface-alt border border-hairline/25 focus:border-accent focus:ring-accent text-xs text-ink-strong px-2.5 py-2 max-h-24"></textarea>
                                    <button type="submit"
                                            :disabled="$store.messenger.sending || !$store.messenger.composerBody.trim()"
                                            class="px-3 py-2 rounded-lg bg-accent hover:bg-accent-soft text-accent-ink text-xs font-bold btn-glow disabled:opacity-50 cursor-pointer shrink-0">
                                        Send
                                    </button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
    </div>
</div>
