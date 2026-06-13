<x-layouts.app title="Register">
    <div class="mx-auto max-w-md rounded-xl border border-slate-800 bg-slate-900/60 p-8">
        <h1 class="text-2xl font-bold text-white">Create a student account</h1>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="/register" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm text-slate-400">Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            </div>
            <div>
                <label class="block text-sm text-slate-400">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            </div>
            <div>
                <label class="block text-sm text-slate-400">Password</label>
                <input type="password" name="password" required
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            </div>
            <div>
                <label class="block text-sm text-slate-400">Confirm password</label>
                <input type="password" name="password_confirmation" required
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
            </div>
            <button class="w-full rounded-lg bg-indigo-500 px-4 py-2.5 font-medium text-white hover:bg-indigo-400">
                Register
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-slate-500">
            Have an account? <a href="/login" class="text-indigo-400 hover:text-indigo-300">Log in</a>
        </p>
    </div>
</x-layouts.app>
