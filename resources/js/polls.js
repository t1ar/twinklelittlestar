export function registerPollComponents(Alpine) {
    Alpine.data('pollCard', ({ initial, canVote, isAuthenticated, loginUrl }) => ({
        poll: initial,
        selectedIds: Array.isArray(initial?.user_option_ids) ? [...initial.user_option_ids] : [],
        viewingResults: !isAuthenticated || Boolean(initial?.is_closed) || Boolean(initial?.has_voted),
        pending: false,
        error: '',

        get totalVotersLabel() {
            const count = Number(this.poll?.total_voters || 0);
            return count === 1 ? '1 voter' : `${count} voters`;
        },

        isOptionSelected(optionId) {
            return this.selectedIds.includes(Number(optionId));
        },

        isUserVote(optionId) {
            return Array.isArray(this.poll?.user_option_ids)
                && this.poll.user_option_ids.includes(Number(optionId));
        },

        selectSingle(optionId) {
            if (this.pending || !canVote || this.poll?.is_closed) {
                return;
            }
            const id = Number(optionId);
            const current = Array.isArray(this.poll?.user_option_ids) ? this.poll.user_option_ids : [];
            const nextIds = current.includes(id) ? [] : [id];
            this.selectedIds = [...nextIds];
            this.submitVote(nextIds);
        },

        toggleMulti(optionId) {
            if (this.pending || !canVote || this.poll?.is_closed) {
                return;
            }
            const id = Number(optionId);
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter((v) => v !== id);
            } else {
                this.selectedIds = [...this.selectedIds, id];
            }
        },

        submitMulti() {
            this.submitVote([...this.selectedIds]);
        },

        clearVote() {
            this.selectedIds = [];
            this.submitVote([]);
        },

        enterEditMode() {
            if (!canVote || this.poll?.is_closed) {
                return;
            }
            this.selectedIds = Array.isArray(this.poll?.user_option_ids)
                ? [...this.poll.user_option_ids]
                : [];
            this.viewingResults = false;
            this.error = '';
        },

        togglePeek() {
            this.viewingResults = !this.viewingResults;
        },

        async submitVote(optionIds) {
            if (this.pending || !this.poll?.vote_url) {
                return;
            }

            this.pending = true;
            this.error = '';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.poll.vote_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ option_ids: optionIds }),
                });

                if (res.status === 401) {
                    window.location.href = loginUrl || '/login';
                    return;
                }

                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.error = data.message || 'Could not submit your vote.';
                    return;
                }

                this.poll = data;
                this.selectedIds = Array.isArray(data.user_option_ids) ? [...data.user_option_ids] : [];
                this.viewingResults = Boolean(data.has_voted) || Boolean(data.is_closed);
            } catch {
                this.error = 'Network error while submitting vote.';
            } finally {
                this.pending = false;
            }
        },

        async closePoll() {
            if (this.pending || !this.poll?.close_url || !this.poll?.can_close) {
                return;
            }

            if (!window.confirm('Close this poll early? Voters will no longer be able to vote or change votes.')) {
                return;
            }

            this.pending = true;
            this.error = '';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.poll.close_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.error = data.message || 'Could not close poll.';
                    return;
                }

                this.poll = data;
                this.viewingResults = true;
            } catch {
                this.error = 'Network error while closing poll.';
            } finally {
                this.pending = false;
            }
        },
    }));
}
