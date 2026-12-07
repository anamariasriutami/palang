{{--
    Pemberitahuan hasil aksi (notification banner GOV.UK): di atas konten,
    tidak hilang sendiri, teks biasa (tidak pernah HTML).
--}}
@php
    $messages = collect([
        ['type' => 'ok', 'title' => 'Berhasil', 'text' => session('success')],
        ['type' => 'wait', 'title' => 'Perlu perhatian', 'text' => session('warning')],
        ['type' => 'no', 'title' => 'Tidak berhasil', 'text' => session('error'), 'list' => session('error_list', [])],
    ])->filter(fn ($m) => filled($m['text']));
@endphp
@foreach ($messages as $m)
    @php
        $edge = ['ok' => 'border-ok', 'wait' => 'border-wait', 'no' => 'border-no'][$m['type']];
        $head = ['ok' => 'bg-ok text-white', 'wait' => 'bg-wait text-white', 'no' => 'bg-no text-white'][$m['type']];
    @endphp
    <div x-data="{ show: true }" x-show="show" class="mb-8 border-[3px] {{ $edge }}" role="{{ $m['type'] === 'no' ? 'alert' : 'status' }}">
        <div class="flex items-center justify-between px-4 py-1.5 font-bold {{ $head }}">
            <span>{{ $m['title'] }}</span>
            <button type="button" class="text-sm font-normal text-white underline underline-offset-2" @click="show = false">Tutup</button>
        </div>
        <div class="bg-sheet px-4 py-3">
            <p class="text-lg font-bold">{{ $m['text'] }}</p>
            @if (!empty($m['list']))
                <ul class="mt-1.5 list-disc space-y-0.5 pl-5">
                    @foreach ($m['list'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endforeach
