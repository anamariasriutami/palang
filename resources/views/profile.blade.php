<x-app-layout>
    <x-slot name="title">Akun</x-slot>
    <x-slot name="subtitle">Nama dan email dikelola admin akademik. Anda dapat mengganti kata sandi di sini.</x-slot>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)]">
        <section class="sheet self-start">
            <div class="sheet-head"><h2 class="sheet-title">Identitas akun</h2></div>
            <dl class="form-rows px-5 py-1">
                <div><dt>Nama</dt><dd>{{ auth()->user()->name }}</dd></div>
                <div><dt>Email</dt><dd class="break-all">{{ auth()->user()->email }}</dd></div>
                <div><dt>Peran</dt><dd>{{ ['admin' => 'Admin akademik', 'dosen' => 'Dosen wali', 'mahasiswa' => 'Mahasiswa'][auth()->user()->role] ?? auth()->user()->role }}</dd></div>
            </dl>
        </section>

        <section class="sheet">
            <livewire:profile.update-password-form />
        </section>
    </div>
</x-app-layout>
