<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Career 180 — Student' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-950 text-slate-200 antialiased">
    <nav class="border-b border-slate-800">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
            <a href="/" class="font-semibold text-white">Career 180 · Student</a>
            <div class="flex items-center gap-4 text-sm">
                @auth
                    <a href="/subscribe" class="text-slate-300 hover:text-white">Subscribe</a>
                    <a href="/my-subscriptions" class="text-slate-300 hover:text-white">My subscriptions</a>
                    <a href="/admin" class="text-indigo-400 hover:text-indigo-300">Admin</a>
                    <span class="text-slate-500">{{ auth()->user()->name }}</span>
                    <form method="POST" action="/logout" class="inline">
                        @csrf
                        <button class="text-slate-400 hover:text-white">Logout</button>
                    </form>
                @else
                    <a href="/login" class="text-slate-300 hover:text-white">Login</a>
                    <a href="/register" class="text-indigo-400 hover:text-indigo-300">Register</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-5xl px-6 py-10">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
