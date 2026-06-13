<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instructor Revenue Ledger — Career 180</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-200 antialiased">
    <div class="mx-auto max-w-5xl px-6 py-16">

        <header class="mb-12">
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-400">Career 180 · Hiring Quest</p>
            <h1 class="mt-2 text-4xl font-bold text-white">Instructor Revenue Ledger</h1>
            <p class="mt-4 max-w-2xl text-lg text-slate-400">
                The money core of an LMS: subscription payments in, instructor payouts out —
                accurate, and correct even when things run twice, crash, or time out.
            </p>
            <div class="mt-6 flex gap-3">
                @auth
                    <a href="/subscribe" class="rounded-lg bg-indigo-500 px-5 py-2.5 font-medium text-white hover:bg-indigo-400">Subscribe →</a>
                    <a href="/my-subscriptions" class="rounded-lg border border-slate-700 px-5 py-2.5 font-medium text-slate-300 hover:bg-slate-800">My subscriptions</a>
                @else
                    <a href="/login" class="rounded-lg bg-indigo-500 px-5 py-2.5 font-medium text-white hover:bg-indigo-400">Student login →</a>
                    <a href="/register" class="rounded-lg border border-slate-700 px-5 py-2.5 font-medium text-slate-300 hover:bg-slate-800">Register</a>
                @endauth
                <a href="/admin" class="rounded-lg border border-slate-700 px-5 py-2.5 font-medium text-slate-300 hover:bg-slate-800">Admin panel</a>
            </div>
        </header>

        {{-- Live figures straight from the ledger --}}
        <section class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @php
                $cards = [
                    ['Active subs', number_format($subscriptions)],
                    ['Instructors', number_format($instructors)],
                    ['Ledger rows', number_format($ledgerRows)],
                    ['Owed now', '$'.number_format($owedCents / 100, 2)],
                    ['Paid out', '$'.number_format($paidCents / 100, 2)],
                    ['Platform', '$'.number_format($platformCents / 100, 2)],
                ];
            @endphp
            @foreach ($cards as [$label, $value])
                <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
                    <dt class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-semibold text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </section>

        @if (!empty($payouts))
            <section class="mt-6 rounded-xl border border-slate-800 bg-slate-900/60 p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Payouts by status</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @php
                        $colors = ['paid' => 'bg-emerald-500/15 text-emerald-300', 'failed' => 'bg-rose-500/15 text-rose-300',
                                   'in_doubt' => 'bg-amber-500/15 text-amber-300', 'processing' => 'bg-sky-500/15 text-sky-300',
                                   'pending' => 'bg-slate-500/15 text-slate-300'];
                    @endphp
                    @foreach ($payouts as $status => $count)
                        <span class="rounded-full px-3 py-1 text-sm font-medium {{ $colors[$status] ?? 'bg-slate-700' }}">
                            {{ $status }} · {{ $count }}
                        </span>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- The three principles --}}
        <section class="mt-12 grid gap-6 md:grid-cols-3">
            <div class="rounded-xl border border-slate-800 p-6">
                <h3 class="font-semibold text-white">Append-only ledger</h3>
                <p class="mt-2 text-sm text-slate-400">Every balance is the sum of immutable rows in integer cents — never a stored number that can drift.</p>
            </div>
            <div class="rounded-xl border border-slate-800 p-6">
                <h3 class="font-semibold text-white">Escrow → earned daily</h3>
                <p class="mt-2 text-sm text-slate-400">Up-front money is a liability, recognised one day at a time. Refunds become a subtraction, not a clawback.</p>
            </div>
            <div class="rounded-xl border border-slate-800 p-6">
                <h3 class="font-semibold text-white">Reserve-then-confirm payouts</h3>
                <p class="mt-2 text-sm text-slate-400">The balance is debited before the provider is called, so a retry or crash can never pay an instructor twice.</p>
            </div>
        </section>

        {{-- How to drive it --}}
        <section class="mt-12">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Run the pipeline</h2>
            <pre class="mt-3 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900 p-5 text-sm text-slate-300"><code>php artisan earnings:accrue            # escrow → earned, daily (idempotent)
php artisan payouts:run --period=2026-06   # queue a payout job per instructor owed
php artisan queue:work --stop-when-empty   # process the payout jobs
php artisan payouts:reconcile          # resolve timeouts &amp; crashed workers</code></pre>
        </section>

        <footer class="mt-16 border-t border-slate-800 pt-6 text-sm text-slate-500">
            Laravel {{ Illuminate\Foundation\Application::VERSION }} · PHP {{ PHP_VERSION }} ·
            Full reasoning in <code class="text-slate-400">docs/ARCHITECTURE.md</code>
        </footer>
    </div>
</body>
</html>
