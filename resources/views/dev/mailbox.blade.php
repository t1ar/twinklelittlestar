<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-[#FFFFFF] leading-tight">
                    Dev Mailbox (Local Only)
                </h2>
                <p class="text-xs text-[#C7D2E0]/75 mt-0.5">
                    Captured outgoing emails while MAIL_MAILER is set to {{ config('mail.default') }}.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('password.request') }}"
                   class="px-3.5 py-2 bg-[#060914] border border-[#D4B06A]/35 text-[#F0D79A] text-xs font-semibold rounded-lg nav-hover-gold">
                    Forgot Password Form
                </a>
                <form method="POST" action="{{ route('dev.mailbox.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-3.5 py-2 bg-[#060914] border border-red-400/35 text-red-300 text-xs font-semibold rounded-lg hover:bg-red-500/15 cursor-pointer">
                        Clear Inbox
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div class="rounded-xl bg-[#D4B06A]/15 border border-[#D4B06A]/40 px-4 py-3 text-sm text-[#F0D79A]">
                {{ session('status') }}
            </div>
        @endif

        @forelse ($messages as $msg)
            <article class="panel-elevated rounded-xl p-5 border border-[#D4B06A]/20 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-[#FFFFFF] text-base">{{ $msg['subject'] ?? '(No Subject)' }}</h3>
                        <p class="text-xs text-[#C7D2E0]/80 mt-0.5">
                            To: <span class="text-[#F0D79A]">{{ $msg['to'] ?? 'unknown' }}</span>
                            · {{ \Carbon\Carbon::parse($msg['sent_at'] ?? now())->diffForHumans() }}
                        </p>
                    </div>

                    @if (! empty($msg['reset_url']))
                        <a href="{{ $msg['reset_url'] }}"
                           class="px-3.5 py-1.5 rounded-lg bg-[#D4B06A] hover:bg-[#F0D79A] text-[#764E00] text-xs font-bold btn-glow transition-all">
                            Open Reset Link
                        </a>
                    @endif
                </div>

                @if (! empty($msg['text']))
                    <pre class="p-3.5 rounded-lg bg-[#060914] border border-[#D4B06A]/15 text-xs text-[#C7D2E0] whitespace-pre-wrap overflow-x-auto">{{ $msg['text'] }}</pre>
                @endif
            </article>
        @empty
            <div class="panel-elevated rounded-xl p-8 border border-[#D4B06A]/15 text-center text-[#C7D2E0]">
                No captured emails yet. Trigger a Forgot Password or Security Alert to see it here.
            </div>
        @endforelse
    </div>
</x-app-layout>
