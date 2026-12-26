<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="themeSwitcher" :data-theme="mode">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <meta name="robots" content="noindex, nofollow">
    <title>Entrar | NBTech Admin</title>
    @include('partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f0f1f5] dark:bg-[#0a0e15]">
    <div class="mx-auto flex min-h-screen w-full max-w-6xl items-center px-6 py-12">
        <div class="grid w-full gap-10 lg:grid-cols-2">
            <div class="space-y-5" data-reveal>
                <picture>
                    <source srcset="/branding/logo/logo-clean.webp" type="image/webp">
                    <img src="/branding/logo/logo-clean.png" alt="NBTech" class="h-16 w-16 object-contain shadow-sm">
                </picture>
                <h1 class="font-display text-7xl leading-none text-[#0a0e15] dark:text-white">Painel Admin</h1>
                <p class="text-[#4e576a] dark:text-[#e0e4eb]">Acede ao dashboard de gestão de conteúdos e oportunidades da NBTech.</p>
                @include('partials.theme-toggle')
            </div>

            <div class="panel p-8" data-reveal>
                <h2 class="mb-6 text-xl font-semibold">Autenticação</h2>

                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-700/70 dark:bg-emerald-950/30 dark:text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-300 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-700/70 dark:bg-rose-950/30 dark:text-rose-200">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                        <input id="email" name="email" type="email" autocomplete="username" required autofocus class="w-full rounded-xl border border-[#9ea9bc] bg-white px-4 py-2.5 text-sm dark:border-[#4e576a] dark:bg-[#212631] dark:text-[#ffffff]" value="{{ old('email') }}">
                    </div>
                    <div x-data="{ showPassword: false }">
                        <label for="password" class="mb-1 block text-sm font-medium">Password</label>
                        <div class="relative">
                            <input id="password" name="password" autocomplete="current-password" :type="showPassword ? 'text' : 'password'" required class="w-full rounded-xl border border-[#9ea9bc] bg-white px-4 py-2.5 pr-12 text-sm dark:border-[#4e576a] dark:bg-[#212631] dark:text-[#ffffff]">
                            <button
                                type="button"
                                data-password-toggle
                                aria-label="Mostrar password"
                                @click="showPassword = ! showPassword"
                                x-bind:aria-label="showPassword ? 'Ocultar password' : 'Mostrar password'"
                                class="absolute right-2 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-[#7a8497] transition hover:text-brand-600 focus-visible:text-brand-600 dark:text-[#aeb8c9] dark:hover:text-brand-300"
                            >
                                <svg x-show="!showPassword" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 10.7a3 3 0 0 0 4.2 4.2" />
                                    <path d="M9.9 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a18.6 18.6 0 0 1-3.2 4.2" />
                                    <path d="M6.7 6.7A18.2 18.2 0 0 0 2 12s3.5 7 10 7a10.7 10.7 0 0 0 5.3-1.3" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <label class="flex items-center gap-2 text-[#4e576a] dark:text-[#e0e4eb]">
                            <input type="checkbox" name="remember" class="rounded border-[#9ea9bc]">
                            Manter sessão iniciada
                        </label>
                        <a href="{{ route('password.request') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-300">Esqueceste-te da password?</a>
                    </div>
                    <button class="btn-primary w-full" type="submit">Entrar no Admin</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
