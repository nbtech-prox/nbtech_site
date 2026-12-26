<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="themeSwitcher" :data-theme="mode">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <meta name="robots" content="noindex, nofollow">
    <title>Recuperar password | NBTech Admin</title>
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
                <h1 class="font-display text-6xl leading-none text-[#0a0e15] dark:text-white sm:text-7xl">Recuperar password</h1>
                <p class="text-[#4e576a] dark:text-[#e0e4eb]">Indica o email da tua conta de administrador. Vamos enviar-te um link para definires uma nova password.</p>
                @include('partials.theme-toggle')
            </div>

            <div class="panel p-8" data-reveal>
                <h2 class="mb-6 text-xl font-semibold">Enviar link de recuperação</h2>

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

                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                        <input id="email" name="email" type="email" autocomplete="username" required autofocus class="w-full rounded-xl border border-[#9ea9bc] bg-white px-4 py-2.5 text-sm dark:border-[#4e576a] dark:bg-[#212631] dark:text-[#ffffff]" value="{{ old('email') }}">
                    </div>
                    <button class="btn-primary w-full" type="submit">Enviar link</button>
                    <p class="text-center text-sm">
                        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-300">← Voltar ao login</a>
                    </p>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
