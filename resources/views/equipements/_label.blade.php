<article class="equipment-label flex min-h-72 flex-col items-center justify-between rounded-xl border-2 border-ink bg-white p-5 text-center text-ink shadow-sm">
    <div class="w-full border-b border-zinc-200 pb-3">
        <div class="flex items-center justify-center gap-2"><span class="grid size-6 place-items-center rounded bg-signal text-[10px] font-black text-white">L</span><p class="text-[9px] font-extrabold uppercase tracking-[0.18em]">LogisTV · Inventaire</p></div>
        <h2 class="mt-3 text-xl font-extrabold tracking-[-0.035em]">{{ $equipement->nom }}</h2>
        <p class="mt-1 text-[10px] font-semibold text-zinc-500">{{ $equipement->categorie }} · {{ $equipement->serial }}</p>
    </div>
    <img src="{{ route('equipements.qr', $equipement) }}" alt="QR code de {{ $equipement->nom }}" class="my-4 size-36">
    <p class="break-all text-[8px] font-semibold text-zinc-500">{{ $equipement->uuid }}</p>
</article>
