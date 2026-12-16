import Alpine from 'alpinejs';
import { registerMessengerStore } from './messages';
import { registerPollComponents } from './polls';
import { registerTierListComponents } from './tierlist';
import { registerCommentComposer } from './comment-composer';
import { registerPostImageComposer } from './post-image-composer';
import { hydrateLocalTimes } from './local-time';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => hydrateLocalTimes());
} else {
    hydrateLocalTimes();
}

window.Alpine = Alpine;

registerMessengerStore(Alpine);
registerPollComponents(Alpine);
registerTierListComponents(Alpine);
registerCommentComposer(Alpine);
registerPostImageComposer(Alpine);

Alpine.data('voteControl', ({ url, initialScore, initialVote }) => ({
    score: Number(initialScore) || 0,
    userVote: Number(initialVote) || 0,
    pending: false,

    async cast(value) {
        if (this.pending) {
            return;
        }

        const prevScore = this.score;
        const prevVote = this.userVote;
        const nextVote = prevVote === value ? 0 : value;
        const delta = nextVote - prevVote;

        this.userVote = nextVote;
        this.score = prevScore + delta;
        this.pending = true;

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ value }),
            });

            if (res.status === 401) {
                window.location.href = '/login';
                return;
            }

            if (! res.ok) {
                this.score = prevScore;
                this.userVote = prevVote;
                return;
            }

            const data = await res.json();
            if (typeof data.score === 'number') {
                this.score = data.score;
            }
            if (typeof data.user_vote === 'number') {
                this.userVote = data.user_vote;
            }
        } catch {
            this.score = prevScore;
            this.userVote = prevVote;
        } finally {
            this.pending = false;
        }
    },
}));

Alpine.start();
