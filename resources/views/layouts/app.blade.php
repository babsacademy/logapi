<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#090909">
    <title>@yield('title', 'Régie') · LogisTV</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[17rem_minmax(0,1fr)]">
        <aside class="bg-ink text-white lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:w-[17rem] lg:flex-col">
            <div class="flex items-center justify-between border-b border-white/10 px-5 py-5 lg:px-6 lg:py-7">
                <a href="{{ route('dashboard') }}" class="group flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-lg bg-signal text-lg font-black text-white shadow-[0_0_0_4px_rgba(215,25,32,.16)]">L</span>
                    <span><strong class="block text-lg font-extrabold tracking-[-0.04em]">LogisTV</strong><small class="block text-[9px] font-bold uppercase tracking-[0.18em] text-white/40">Régie matériel</small></span>
                </a>
                <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-white/55"><i class="size-2 rounded-full bg-red-500 shadow-[0_0_0_4px_rgba(239,68,68,.12)]"></i> En ligne</span>
            </div>
            <nav class="flex gap-2 overflow-x-auto px-3 py-3 lg:grid lg:gap-1 lg:overflow-visible lg:px-4 lg:py-6" aria-label="Navigation principale">
                @foreach ([
                    ['dashboard', 'Tableau de bord', '01'],
                    ['equipements.*', 'Équipements', '02'],
                    ['mouvements.*', 'Mouvements', '03'],
                    ['users.*', 'Utilisateurs', '04'],
                ] as [$pattern, $label, $number])
                    @continue($pattern === 'users.*' && auth()->user()->cannot('viewAny', App\Models\User::class))
                    <a href="{{ $pattern === 'dashboard' ? route('dashboard') : route(str_replace('.*', '.index', $pattern)) }}"
                       class="group flex min-w-max items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold {{ request()->routeIs($pattern) ? 'bg-signal text-white shadow-lg shadow-red-950/30' : 'text-white/55 hover:bg-white/8 hover:text-white' }}">
                        <span class="text-[9px] font-extrabold tracking-wider {{ request()->routeIs($pattern) ? 'text-white/70' : 'text-white/25 group-hover:text-white/50' }}">{{ $number }}</span>{{ $label }}
                    </a>
                @endforeach
            </nav>
            <div class="flex items-center justify-between gap-4 border-t border-white/10 px-5 py-3 lg:hidden">
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-white">{{ auth()->user()->name }}</p>
                    <p class="text-[9px] font-bold uppercase tracking-wider text-red-400">{{ auth()->user()->role }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    @method('DELETE')
                    <button class="rounded-lg border border-white/15 px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-white/70 hover:border-white/35 hover:text-white">Se déconnecter</button>
                </form>
            </div>
            <div class="hidden px-4 pb-5 lg:mt-auto lg:block">
                <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                    <div class="flex items-center gap-3"><span class="grid size-9 place-items-center rounded-full bg-white text-sm font-extrabold text-ink">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div class="min-w-0"><p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p><p class="text-[10px] font-bold uppercase tracking-wider text-red-400">{{ auth()->user()->role }}</p></div></div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf @method('DELETE')<button class="w-full rounded-lg border border-white/10 px-3 py-2 text-xs font-semibold text-white/50 hover:border-white/30 hover:text-white">Se déconnecter</button></form>
                </div>
            </div>
        </aside>
        <div class="min-w-0 lg:col-start-2">
            <header class="app-topbar hidden h-16 items-center justify-between border-b border-zinc-200 bg-white px-6 lg:flex xl:px-10">
                <p class="text-xs font-semibold text-zinc-500">Inventaire central · {{ now()->format('d/m/Y') }}</p>
                <div class="flex items-center gap-3"><span class="text-xs font-semibold text-zinc-500">{{ auth()->user()->name }}</span><span class="rounded-md bg-black px-2.5 py-1 text-[9px] font-bold uppercase tracking-wider text-white">{{ auth()->user()->role }}</span></div>
            </header>
            <main class="min-w-0 px-4 py-7 sm:px-6 lg:px-8 lg:py-8 xl:px-10">
                <div class="mx-auto max-w-[1500px]">
                    @if (session('success'))
                        <div class="mb-6 flex items-start gap-3 rounded-xl border border-zinc-900 bg-ink px-4 py-3 text-sm text-white"><span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-signal text-[10px] font-black">✓</span><p>{{ session('success') }}</p></div>
                    @endif
                    @if ($errors->any())
                        <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-signal text-[10px] font-black text-white">!</span><p>{{ $errors->first() }}</p></div>
                    @endif
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
