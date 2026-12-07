{{-- Ubah + hapus untuk satu baris tabel admin: tautan teks, bukan ikon. --}}
<div class="flex items-center justify-end gap-4 whitespace-nowrap">
    <a href="{{ $edit }}" class="link">Ubah<span class="sr-only"> {{ $label }}</span></a>
    <x-confirm :action="$destroy" method="DELETE"
        title="Hapus {{ $label }}?"
        :message="$warning ?? 'Data yang masih dipakai data lain tidak dapat dihapus.'"
        confirm="Hapus" variant="danger" trigger-class="btn-quiet-danger" aria-label="Hapus {{ $label }}">
        <x-slot name="trigger">Hapus</x-slot>
    </x-confirm>
</div>
