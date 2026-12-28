@props(['count' => 8])

<section id="catalog-skeleton" aria-label="Memuat katalog barang" class="hidden">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @for ($i = 0; $i < $count; $i++)
            <div class="animate-pulse overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="mb-4 h-40 w-full rounded-xl bg-slate-200"></div>
                <div class="mb-2 h-4 w-1/3 rounded bg-slate-200"></div>
                <div class="mb-3 h-5 w-4/5 rounded bg-slate-200"></div>
                <div class="mb-4 h-6 w-1/2 rounded bg-slate-200"></div>
                <div class="flex gap-2">
                    <div class="h-9 flex-1 rounded-lg bg-slate-200"></div>
                    <div class="h-9 w-20 rounded-lg bg-slate-200"></div>
                </div>
            </div>
        @endfor
    </div>
</section>
