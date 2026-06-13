<x-layouts.app title="Login">
    <div class="mx-auto max-w-md rounded-xl border border-slate-800 bg-slate-900/60 p-8">
        <h1 class="text-2xl font-bold text-white">Student login</h1>
        <p class="mt-1 text-sm text-slate-400">Log in to subscribe and manage your subscriptions.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="/login" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm text-slate-400">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            </div>
            <div>
                <label class="block text-sm text-slate-400">Password</label>
                <input type="password" name="password" required
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input type="checkbox" name="remember"> Remember me
            </label>
            <button class="w-full rounded-lg bg-indigo-500 px-4 py-2.5 font-medium text-white hover:bg-indigo-400">
                Log in
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-slate-500">
            No account? <a href="/register" class="text-indigo-400 hover:text-indigo-300">Register</a>
        </p>
    </div>
</x-layouts.app>
