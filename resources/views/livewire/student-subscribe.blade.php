<div class="space-y-6">

    @if (session('subscribed'))
        <div class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-4 text-emerald-300">
            {{ session('subscribed') }}
        </div>
    @endif

    <div class="grid gap-6 md:grid-cols-2">
        {{-- The form --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6 space-y-5">
            <h2 class="text-lg font-semibold text-white">Subscribe to the platform</h2>

            <p class="text-sm text-slate-500">Subscribing as <span class="text-slate-300">{{ auth()->user()->name }}</span>.</p>

            <div>
                <label class="block text-sm text-slate-400">Plan</label>
                <select wire:model.live="plan"
                        class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
                    @foreach ($plans as $key => $cents)
                        <option value="{{ $key }}">
                            {{ ucfirst($key) }} — ${{ number_format($cents / 100, 2) }} ({{ $planDays[$key] }} days)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm text-slate-400">Instructors this subscription grants access to</label>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    @foreach ($instructors as $instructor)
                        <label class="flex items-center gap-2 rounded-lg border border-slate-800 bg-slate-950 px-3 py-2 text-sm text-slate-300">
                            <input type="checkbox" value="{{ $instructor->id }}" wire:model="instructorIds">
                            {{ $instructor->name }}
                        </label>
                    @endforeach
                </div>
                @error('instructorIds') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button wire:click="subscribe"
                    class="w-full rounded-lg bg-indigo-500 px-4 py-2.5 font-medium text-white hover:bg-indigo-400">
                Pay ${{ number_format($this->priceCents() / 100, 2) }} up front
            </button>
        </div>

        {{-- What happened --}}
        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-6">
            <h2 class="text-lg font-semibold text-white">What happens to the money</h2>

            @if ($lastResult)
                <p class="mt-2 text-sm text-slate-400">Subscription #{{ $lastResult['id'] }} ({{ $lastResult['plan'] }}):</p>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-400">Paid up front</dt>
                        <dd class="font-medium text-white">${{ number_format($lastResult['amount'] / 100, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">Platform cut (escrow)</dt>
                        <dd class="text-slate-300">${{ number_format($lastResult['platform'] / 100, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">Instructor pool (escrow)</dt>
                        <dd class="text-slate-300">${{ number_format($lastResult['instructorPool'] / 100, 2) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-800 pt-2"><dt class="text-slate-400">Recognised over</dt>
                        <dd class="text-slate-300">{{ $lastResult['days'] }} days</dd></div>
                </dl>
                <p class="mt-4 rounded-lg bg-slate-950 p-3 text-xs text-slate-500">
                    Nothing is earned yet — the whole payment sits in escrow and is recognised
                    one day at a time. No ledger earning rows exist for this subscription until
                    <code>earnings:accrue</code> runs.
                </p>
            @else
                <p class="mt-2 text-sm text-slate-500">
                    Subscribe to see the split. The payment is divided into the platform cut and
                    the instructor pool, both held in escrow and earned day-by-day across the term.
                </p>
            @endif
        </div>
    </div>
</div>
