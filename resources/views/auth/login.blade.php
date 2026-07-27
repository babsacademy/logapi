<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#090909"><title>Connexion · LogisTV</title>@vite(['resources/css/app.css'])</head>
<body class="min-h-screen bg-white antialiased">
    <main class="grid min-h-screen lg:grid-cols-[minmax(0,1.15fr)_minmax(28rem,.85fr)]">
        <section class="newsroom-grid relative hidden overflow-hidden bg-ink p-12 text-white lg:flex lg:flex-col lg:justify-between xl:p-16">
            <div class="absolute -right-24 top-1/2 size-96 -translate-y-1/2 rounded-full border-[70px] border-signal/90"></div>
            <div class="relative flex items-center gap-3"><span class="grid size-11 place-items-center rounded-lg bg-signal text-xl font-black">L</span><div><strong class="block text-xl font-extrabold tracking-[-0.04em]">LogisTV</strong><small class="text-[9px] font-bold uppercase tracking-[0.2em] text-white/40">Inventaire central</small></div></div>
            <div class="relative max-w-2xl"><p class="mb-5 flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-[0.2em] text-red-400"><span class="h-px w-8 bg-red-500"></span> Centre de contrôle</p><h1 class="text-5xl font-extrabold leading-[.98] tracking-[-0.065em] xl:text-7xl">Le matériel.<br><span class="text-signal">Sous contrôle.</span></h1><p class="mt-7 max-w-lg text-sm leading-6 text-white/50">Inventaire, mouvements, maintenance et synchronisation terrain pour les équipes de production.</p></div>
            <div class="relative grid grid-cols-3 gap-px overflow-hidden rounded-xl border border-white/10 bg-white/10"><div class="bg-ink/90 p-4"><strong class="block text-lg">24/7</strong><small class="text-[9px] uppercase tracking-wider text-white/35">Traçabilité</small></div><div class="bg-ink/90 p-4"><strong class="block text-lg">QR</strong><small class="text-[9px] uppercase tracking-wider text-white/35">Identification</small></div><div class="bg-ink/90 p-4"><strong class="block text-lg">API</strong><small class="text-[9px] uppercase tracking-wider text-white/35">Synchronisée</small></div></div>
        </section>
        <section class="flex items-center justify-center bg-white px-6 py-12 sm:px-10">
            <form method="POST" action="{{ url('/connexion') }}" class="w-full max-w-md">@csrf
                <div class="mb-10 lg:hidden"><span class="grid size-11 place-items-center rounded-lg bg-signal text-xl font-black text-white">L</span></div>
                <p class="eyebrow">Accès sécurisé</p><h2 class="mt-3 text-4xl font-extrabold tracking-[-0.05em] text-ink">Bienvenue</h2><p class="mt-2 text-sm text-zinc-500">Connectez-vous pour accéder à la régie.</p>
                <div class="mt-8 grid gap-5">
                    <label class="field-label">Adresse e-mail<input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="field-control" placeholder="nom@logistv.sn"></label>
                    <label class="field-label">Mot de passe<input name="password" type="password" required autocomplete="current-password" class="field-control" placeholder="Votre mot de passe"></label>
                    @error('email')<p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>@enderror
                    <button class="btn-primary mt-2 min-h-13 w-full">Ouvrir la régie <span>→</span></button>
                </div>
                <p class="mt-8 text-center text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Accès réservé au personnel autorisé</p>
            </form>
        </section>
    </main>
</body></html>
