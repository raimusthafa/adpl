<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TelU-Marketplace — Katalog Preloved Kampus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    {{-- Header --}}
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('catalog.index') }}" class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-red-700 text-sm font-bold text-white shadow-sm">
                    TU
                </span>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-slate-900">TelU-Marketplace</h1>
                    <p class="text-xs text-slate-500">PoC Modular Monolith &bull; Laravel Framework</p>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    id="toggle-skeleton-btn"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100"
                >
                    Preview Skeleton
                </button>
                <a
                    href="/docs/api"
                    class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-700"
                >
                    API Docs (OpenAPI)
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Search & Filter Bar --}}
        <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <form method="GET" action="{{ route('catalog.index') }}" id="search-form" class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <label for="search-input" class="sr-only">Cari barang</label>
                    <input
                        id="search-input"
                        type="search"
                        name="q"
                        value="{{ $keyword }}"
                        placeholder="Cari buku kuliah, elektronik, peralatan asrama..."
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-red-600 focus:bg-white focus:ring-2 focus:ring-red-100 focus:outline-none"
                    >
                </div>
                <select
                    name="category"
                    aria-label="Filter kategori"
                    class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 focus:border-red-600 focus:bg-white focus:ring-2 focus:ring-red-100 focus:outline-none"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($selectedCategory === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
                <button
                    type="submit"
                    class="rounded-xl bg-red-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 focus:ring-2 focus:ring-red-200 focus:outline-none"
                >
                    Cari Barang
                </button>
            </form>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <p>
                    Menampilkan <strong class="text-slate-800">{{ $items->count() }}</strong> dari
                    <strong class="text-slate-800">{{ $items->total() }}</strong> barang tersedia
                    @if ($keyword !== '')
                        untuk kata kunci "<strong class="text-slate-800">{{ $keyword }}</strong>"
                    @endif
                </p>
                @if ($keyword !== '' || $selectedCategory)
                    <a href="{{ route('catalog.index') }}" class="font-medium text-red-700 hover:underline">
                        Reset Filter
                    </a>
                @endif
            </div>
        </section>

        {{-- Toast feedback for PoC actions --}}
        <div
            id="action-toast"
            role="status"
            aria-live="polite"
            class="mb-6 hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
        ></div>

        {{-- Loading Skeleton Component (Usability, Priority 4) --}}
        <section id="catalog-skeleton" aria-label="Memuat katalog barang" class="hidden">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @for ($i = 0; $i < 8; $i++)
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

        {{-- Responsive Product Grid (mobile: 1, tablet: 2, desktop: 4) --}}
        <section id="catalog-grid">
            @if ($items->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <h2 class="text-base font-semibold text-slate-800">Barang tidak ditemukan</h2>
                    <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($items as $item)
                        <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                            <div class="flex h-40 items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 px-4 text-center">
                                <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-slate-700 shadow-sm">
                                    {{ $item->category }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col p-4">
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                        {{ str_replace('_', ' ', ucfirst($item->condition)) }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">#{{ $item->id }}</span>
                                </div>

                                <h2 class="line-clamp-2 text-sm font-semibold text-slate-900">
                                    {{ $item->name }}
                                </h2>

                                <p class="mt-2 text-base font-bold text-red-700">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    Penjual: {{ is_array($item->seller ?? null) ? ($item->seller['name'] ?? 'Civitas Tel-U') : ($item->seller?->name ?? 'Civitas Tel-U') }}
                                </p>

                                <div class="mt-4 flex gap-2 pt-2">
                                    <a
                                        href="{{ url('/api/catalog/'.$item->id) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-slate-700"
                                    >
                                        Detail JSON
                                    </a>
                                    <button
                                        type="button"
                                        data-delete-id="{{ $item->id }}"
                                        data-delete-name="{{ $item->name }}"
                                        class="open-delete-modal rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-8">
                    {{ $items->withQueryString()->links() }}
                </div>
            @endif
        </section>
    </main>

    {{-- Delete Confirmation Modal Dialog (Usability, Priority 4) --}}
    <div
        id="delete-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-modal-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h2 id="delete-modal-title" class="text-lg font-bold text-slate-900">
                Konfirmasi Hapus Barang
            </h2>
            <p class="mt-2 text-sm text-slate-600">
                Apakah Anda yakin ingin menghapus barang
                <strong id="delete-modal-item-name" class="text-slate-900"></strong>?
                Tindakan destruktif ini akan diverifikasi RBAC di server dan dicatat ke <code>audit_logs</code>.
            </p>
            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    id="cancel-delete-btn"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="confirm-delete-btn"
                    class="rounded-xl bg-red-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-800"
                >
                    Ya, Hapus Barang
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const searchForm = document.getElementById('search-form');
            const skeleton = document.getElementById('catalog-skeleton');
            const grid = document.getElementById('catalog-grid');
            const toggleSkeletonBtn = document.getElementById('toggle-skeleton-btn');

            const modal = document.getElementById('delete-modal');
            const modalItemName = document.getElementById('delete-modal-item-name');
            const cancelBtn = document.getElementById('cancel-delete-btn');
            const confirmBtn = document.getElementById('confirm-delete-btn');
            const toast = document.getElementById('action-toast');

            let selectedItemId = null;
            let selectedItemName = '';

            // Show loading skeleton when submitting search
            if (searchForm) {
                searchForm.addEventListener('submit', function () {
                    grid.classList.add('hidden');
                    skeleton.classList.remove('hidden');
                });
            }

            // Toggle preview for Usability evidence screenshot
            if (toggleSkeletonBtn) {
                toggleSkeletonBtn.addEventListener('click', function () {
                    const showingSkeleton = !skeleton.classList.contains('hidden');
                    skeleton.classList.toggle('hidden', showingSkeleton);
                    grid.classList.toggle('hidden', !showingSkeleton);
                    toggleSkeletonBtn.textContent = showingSkeleton ? 'Preview Skeleton' : 'Tampilkan Katalog';
                });
            }

            function openModal(id, name) {
                selectedItemId = id;
                selectedItemName = name;
                modalItemName.textContent = name;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                selectedItemId = null;
                selectedItemName = '';
            }

            document.querySelectorAll('.open-delete-modal').forEach(function (button) {
                button.addEventListener('click', function () {
                    openModal(button.dataset.deleteId, button.dataset.deleteName);
                });
            });

            cancelBtn.addEventListener('click', closeModal);

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });

            confirmBtn.addEventListener('click', function () {
                toast.textContent = `Konfirmasi diterima untuk "${selectedItemName}" (ID #${selectedItemId}). Penghapusan aktual diproteksi RBAC pada endpoint DELETE /api/admin/items/${selectedItemId} dan tercatat otomatis di audit_logs.`;
                toast.classList.remove('hidden');
                closeModal();
            });
        })();
    </script>
</body>
</html>
