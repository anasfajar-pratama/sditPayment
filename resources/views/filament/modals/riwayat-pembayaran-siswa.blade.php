@php
    $statusColor = match ($status) {
        'lunas'    => 'success',
        'cicilan'  => 'warning',
        'tunggakan'=> 'danger',
        default    => 'danger',
    };

    $statusLabel = match ($status) {
        'lunas'     => 'Lunas',
        'cicilan'   => 'Cicilan',
        'tunggakan' => 'Tunggakan',
        default     => 'Belum Bayar',
    };

    $isCicilan = $status === 'cicilan';
@endphp

<div class="space-y-4">

    <div class="rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 border-b border-gray-200 dark:border-gray-700">
            <div class="min-w-0">
                <div class="text-sm font-semibold text-gray-950 dark:text-white">{{ $siswa?->nama ?? '—' }}</div>
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $jenis }}
                    @if ($periode)
                        &middot; {{ $periode }}
                    @endif
                    @if ($siswa?->kelasSaatIni?->kelas)
                        &middot; Kls {{ $siswa->kelasSaatIni->kelas }}
                    @endif
                </div>
            </div>
            <x-filament::badge :color="$statusColor">{{ $statusLabel }}</x-filament::badge>
        </div>

        <div class="grid grid-cols-1 {{ $totalPotongan > 0 ? 'sm:grid-cols-4' : 'sm:grid-cols-3' }}">
            <div class="px-3 py-2 border-b border-gray-200 dark:border-gray-700 sm:border-b-0">
                <div class="text-xs text-gray-500 dark:text-gray-400">Total Tagihan</div>
                <div class="text-sm font-semibold text-gray-950 dark:text-white">
                    Rp {{ number_format($totalTagihan, 0, ',', '.') }}
                </div>
            </div>
            <div class="px-3 py-2 border-b border-gray-200 dark:border-gray-700 sm:border-b-0">
                <div class="text-xs text-gray-500 dark:text-gray-400">Nominal Terbayar</div>
                <div class="text-sm font-semibold text-gray-950 dark:text-white">
                    Rp {{ number_format($totalTerbayar, 0, ',', '.') }}
                </div>
            </div>
            @if ($totalPotongan > 0)
                <div class="px-3 py-2 border-b border-gray-200 dark:border-gray-700 sm:border-b-0">
                    <div class="text-xs text-gray-500 dark:text-gray-400">Potongan / Diskon</div>
                    <div class="text-sm font-semibold text-gray-950 dark:text-white">
                        Rp {{ number_format($totalPotongan, 0, ',', '.') }}
                    </div>
                </div>
            @endif
            <div class="px-3 py-2">
                <div class="text-xs text-gray-500 dark:text-gray-400">Sisa Tagihan</div>
                <div class="text-sm font-semibold text-gray-950 dark:text-white">
                    Rp {{ number_format($sisaTagihan, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">
            {{ $isCicilan ? 'History Cicilan' : 'History Pembayaran' }}
        </div>

        @if (empty($pembayarans))
            <div class="flex flex-col items-center justify-center py-10 text-center text-gray-400 dark:text-gray-500">
                <x-heroicon-o-inbox class="h-10 w-10 mb-2" />
                <p class="text-sm">Belum ada pembayaran.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left k-grid-table">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="pb-2 pr-3 font-semibold text-gray-600 dark:text-gray-300">No</th>
                            <th class="pb-2 pr-3 font-semibold text-gray-600 dark:text-gray-300 whitespace-nowrap">Tanggal Bayar</th>
                            <th class="pb-2 pr-3 font-semibold text-gray-600 dark:text-gray-300 text-right whitespace-nowrap">Nominal</th>
                            <th class="pb-2 pr-3 font-semibold text-gray-600 dark:text-gray-300 text-right whitespace-nowrap">Potongan Diskon</th>
                            <th class="pb-2 pr-3 font-semibold text-gray-600 dark:text-gray-300">Keterangan Diskon</th>
                            <th class="pb-2 pr-3 font-semibold text-gray-600 dark:text-gray-300 whitespace-nowrap">Rekening Tujuan</th>
                            <th class="pb-2 text-center font-semibold text-gray-600 dark:text-gray-300">Struk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach ($pembayarans as $bayar)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="py-2.5 pr-3 text-gray-500 dark:text-gray-400">{{ $loop->iteration }}</td>
                                <td class="py-2.5 pr-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $bayar['tanggal'] }}
                                </td>
                                <td class="py-2.5 pr-3 text-right font-medium text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                    Rp {{ number_format($bayar['nominal'], 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 pr-3 text-right text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    @if ($bayar['potongan'] > 0)
                                        &minus;Rp {{ number_format($bayar['potongan'], 0, ',', '.') }}
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 text-gray-600 dark:text-gray-300">
                                    {{ $bayar['keterangan_diskon'] ?: '—' }}
                                </td>
                                <td class="py-2.5 pr-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    {{ $bayar['rekening'] ?: '—' }}
                                    @if ($bayar['pengirim'])
                                        ({{ $bayar['pengirim'] }})
                                    @endif
                                </td>
                                <td class="py-2.5 text-center">
                                    @if ($bayar['struk_url'])
                                        <x-filament::button
                                            tag="a"
                                            size="xs"
                                            color="info"
                                            icon="heroicon-m-eye"
                                            :href="$bayar['struk_url']"
                                            target="_blank"
                                        >
                                            Lihat Struk
                                        </x-filament::button>
                                    @else
                                        <span class="text-gray-300">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-gray-300 dark:border-gray-600">
                            <td class="pt-2.5 pr-3 font-semibold text-gray-700 dark:text-gray-200" colspan="2">Total Terbayar</td>
                            <td class="pt-2.5 pr-3 text-right font-bold text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                Rp {{ number_format($totalTerbayar, 0, ',', '.') }}
                            </td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

</div>
