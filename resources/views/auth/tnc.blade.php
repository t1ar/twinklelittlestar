<x-app-layout>
    <div class="py-8 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="panel-elevated rounded-xl border border-hairline/25 p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-hairline/20">
                <h1 class="text-xl font-bold text-ink-strong tracking-tight">Terms &amp; Conditions</h1>
                <a href="{{ route('home') }}" class="text-xs font-medium text-accent hover:underline">
                    ← Back Home
                </a>
            </div>
            <div class="space-y-4 text-xs sm:text-sm text-ink leading-relaxed">
                <x-tnc-content />
            </div>
        </div>
    </div>
</x-app-layout>
