<div class="space-y-6">

    @if (session('refunded'))
        <div class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-4 text-amber-200">
            {{ session('refunded') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">My subscriptions</h1>
            <p class="text-sm text-slate-500">Hi {{ auth()->user()->name }} — earnings are accrued up to today before display.</p>
        </div>
        <a href="/subscribe" class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400">
            + New subscription
        </a>
    </div>

    @forelse ($rows as $row)
        @php $sub = $row['model']; @endphp
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-white">
                        Subscription #{{ $sub->id }} · {{ ucfirst($sub->plan) }}
                    </h3>
                    <p class="text-sm text-slate-400">
                        {{ $sub->starts_at->toFormattedDateString() }} → {{ $sub->ends_at->toFormattedDateString() }}
                        · {{ $row['daysElapsed'] }}/{{ $sub->total_days }} days elapsed
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        Instructors: {{ $sub->instructors->pluck('name')->join(', ') ?: '—' }}
                    </p>
                </div>

                @if ($sub->status === \App\Models\Subscription::STATUS_ACTIVE)
                    <span class="rounded-full bg-emerald-500/15 px-3 py-1 text-sm text-emerald-300">active</span>
                @elseif ($sub->status === \App\Models\Subscription::STATUS_REFUNDED)
                    <span class="rounded-full bg-amber-500/15 px-3 py-1 text-sm text-amber-300">refunded</span>
                @else
                    <span class="rounded-full bg-slate-500/15 px-3 py-1 text-sm text-slate-300">{{ $sub->status }}</span>
                @endif
            </div>

            <dl class="mt-4 grid grid-cols-3 gap-4 text-sm">
                <div class="rounded-lg bg-slate-950 p-3">
                    <dt class="text-slate-500">Paid up front</dt>
                    <dd class="mt-1 text-lg font-semibold text-white">${{ number_format($sub->amount_cents / 100, 2) }}</dd>
                </div>
                <div class="rounded-lg bg-slate-950 p-3">
                    <dt class="text-slate-500">Earned so far</dt>
                    <dd class="mt-1 text-lg font-semibold text-indigo-300">${{ number_format($row['earned'] / 100, 2) }}</dd>
                </div>
                <div class="rounded-lg bg-slate-950 p-3">
                    <dt class="text-slate-500">Still in escrow</dt>
                    <dd class="mt-1 text-lg font-semibold text-emerald-300">${{ number_format($row['escrow'] / 100, 2) }}</dd>
                </div>
            </dl>

            @if ($sub->status === \App\Models\Subscription::STATUS_ACTIVE)
                <div class="mt-4 flex items-center gap-3">
                    <button wire:click="refund({{ $sub->id }})"
                            wire:confirm="Refund this subscription? Only the unearned escrow (${{ number_format($row['escrow'] / 100, 2) }}) is returned; earned money stays with the creators."
                            class="rounded-lg border border-amber-500/40 px-4 py-2 text-sm font-medium text-amber-300 hover:bg-amber-500/10">
                        Request refund
                    </button>
                    <span class="text-xs text-slate-500">
                        You'd get back ${{ number_format($row['escrow'] / 100, 2) }} (the unearned part).
                    </span>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-slate-800 p-10 text-center text-slate-500">
            You have no subscriptions yet. <a href="/subscribe" class="text-indigo-400">Subscribe first</a>.
        </div>
    @endforelse
</div>
