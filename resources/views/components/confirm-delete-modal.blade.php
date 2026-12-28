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
