@props(['item'])

@php
    $id = is_array($item) ? $item['id'] : $item->id;
    $name = is_array($item) ? $item['name'] : $item->name;
    $category = is_array($item) ? $item['category'] : $item->category;
    $condition = is_array($item) ? $item['condition'] : $item->condition;
    $price = (int) (is_array($item) ? $item['price'] : $item->price);
    $seller = is_array($item) ? ($item['seller'] ?? null) : ($item->seller ?? null);
    $sellerName = is_array($seller) ? ($seller['name'] ?? 'Civitas Tel-U') : ($seller?->name ?? 'Civitas Tel-U');
@endphp

<article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <div class="flex h-40 items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 px-4 text-center">
        <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-slate-700 shadow-sm">
            {{ $category }}
        </span>
    </div>

    <div class="flex flex-1 flex-col p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                {{ str_replace('_', ' ', ucfirst($condition)) }}
            </span>
            <span class="text-[11px] text-slate-400">#{{ $id }}</span>
        </div>

        <h2 class="line-clamp-2 text-sm font-semibold text-slate-900">
            {{ $name }}
        </h2>

        <p class="mt-2 text-base font-bold text-red-700">
            Rp {{ number_format($price, 0, ',', '.') }}
        </p>

        <p class="mt-1 text-xs text-slate-500">
            Penjual: {{ $sellerName }}
        </p>

        <div class="mt-4 flex gap-2 pt-2">
            <a
                href="{{ url('/api/catalog/'.$id) }}"
                target="_blank"
                rel="noopener"
                class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-slate-700"
            >
                Detail JSON
            </a>
            <button
                type="button"
                data-delete-id="{{ $id }}"
                data-delete-name="{{ $name }}"
                class="open-delete-modal rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100"
            >
                Hapus
            </button>
        </div>
    </div>
</article>
