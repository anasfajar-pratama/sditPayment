<x-filament-panels::page>
<div style="display:flex;flex-direction:column;gap:1.25rem;">

    {{-- ── FILTER BAR ─────────────────────────────────────────────────── --}}
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">

        <div style="display:flex;align-items:center;gap:0.75rem;">
            <input type="date" wire:model.live="filterStart"
                style="border:1px solid #d1d5db;border-radius:0.5rem;padding:0.5rem 0.75rem;font-size:0.875rem;background:#fff;min-width:150px;">

            <span style="color:#9ca3af;font-size:0.85rem;">s.d.</span>

            <input type="date" wire:model.live="filterEnd"
                style="border:1px solid #d1d5db;border-radius:0.5rem;padding:0.5rem 0.75rem;font-size:0.875rem;background:#fff;min-width:150px;">

            <span style="font-size:0.875rem;color:#6b7280;font-weight:500;">
                {{ \Carbon\Carbon::parse($filterStart)->format('d M Y') }} — {{ \Carbon\Carbon::parse($filterEnd)->format('d M Y') }}
            </span>
        </div>

        <div x-data="{ open: false }" style="position:relative;">
            <button type="button" x-on:click="open = ! open"
                style="display:inline-flex;align-items:center;gap:0.5rem;background:#1f2937;color:#fff;border-radius:0.5rem;padding:0.5rem 1rem;font-size:0.8rem;font-weight:600;border:none;cursor:pointer;">
                <span style="font-size:1rem;">🖨</span> Cetak
                <span style="font-size:0.7rem;">▾</span>
            </button>

            <div x-show="open" x-cloak x-on:click.outside="open = false"
                style="position:absolute;right:0;top:calc(100% + 0.35rem);min-width:11rem;background:#fff;border:1px solid #e5e7eb;border-radius:0.5rem;box-shadow:0 10px 25px rgba(0,0,0,0.12);z-index:30;overflow:hidden;">
                <a href="{{ route('export.ringkasan', ['start' => $filterStart, 'end' => $filterEnd, 'tab' => $activeTab]) }}"
                    style="display:flex;align-items:center;gap:0.5rem;padding:0.6rem 0.9rem;font-size:0.8rem;font-weight:600;color:#047857;text-decoration:none;">
                    <span style="font-size:0.95rem;">⬇</span> Export CSV
                </a>
                <a href="{{ route('export.ringkasan.excel', ['start' => $filterStart, 'end' => $filterEnd, 'tab' => $activeTab]) }}"
                    style="display:flex;align-items:center;gap:0.5rem;padding:0.6rem 0.9rem;font-size:0.8rem;font-weight:600;color:#047857;text-decoration:none;border-top:1px solid #f3f4f6;">
                    <span style="font-size:0.95rem;">📊</span> Export Excel
                </a>
                <a href="{{ route('kas-ringkasan.pdf', ['start' => $filterStart, 'end' => $filterEnd]) }}" target="_blank"
                    style="display:flex;align-items:center;gap:0.5rem;padding:0.6rem 0.9rem;font-size:0.8rem;font-weight:600;color:#dc2626;text-decoration:none;border-top:1px solid #f3f4f6;">
                    <span style="font-size:0.95rem;">📄</span> Cetak PDF
                </a>
            </div>
        </div>
    </div>

    {{-- ── KAS HARI INI BLOCK (baris sendiri) ──────────────────────────── --}}
    <div wire:click="setTab('kashariini')"
        style="background:linear-gradient(135deg,#059669,#047857);color:#fff;border-radius:0.75rem;padding:1rem 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;cursor:pointer;border:2px solid {{ $activeTab === 'kashariini' ? '#065f46' : 'transparent' }};transition:all 0.15s;">
        <div style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.06em;opacity:0.9;font-weight:700;">Kas Hari Ini</div>
        <div style="font-size:1.4rem;font-weight:800;font-variant-numeric:tabular-nums;">
            Rp {{ number_format($this->totalGabungan, 0, ',', '.') }}
        </div>
    </div>

    {{-- ── RINGKASAN GRID ──────────────────────────────────────────────── --}}
    @php
        $cards = [
            'transfer'             => ['label' => 'Transfer',              'value' => $this->totalTransfer],
            'cash'                 => ['label' => 'Cash',                  'value' => $this->totalCash],
            'pengeluaran'          => ['label' => 'Pengeluaran',           'value' => $this->totalKredit],
            'kashariini'           => ['label' => 'Kas Admin',             'value' => $this->kasHariIni],
            'gabungan'             => ['label' => 'Gabungan',              'value' => $this->totalGabungan],
            'pendapatan_yayasan'   => ['label' => 'Pendapatan Yayasan',    'value' => $this->totalPendapatanYayasan],
            'pengeluaran_yayasan'  => ['label' => 'Pengeluaran Yayasan',   'value' => $this->totalPengeluaranYayasan],
            'yayasan'              => ['label' => 'Gabungan Yayasan',      'value' => $this->totalYayasan],
            'semua'                => ['label' => 'Gabungan Semua',        'value' => $this->totalSemua],
        ];
    @endphp

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0.75rem;">
        @foreach($cards as $key => $card)
            @php
                $isActive = $activeTab === $key;
                $hasValue = $card['value'] > 0;
            @endphp
            <div wire:click="setTab('{{ $key }}')"
                style="
                    cursor:pointer;
                    border-radius:0.75rem;
                    padding:0.85rem 1rem;
                    border:2px solid {{ $isActive ? '#059669' : '#e5e7eb' }};
                    background:{{ $isActive ? '#ecfdf5' : '#fafafa' }};
                    transition:all 0.15s;
                ">
                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:{{ $isActive ? '#047857' : '#9ca3af' }};margin-bottom:0.3rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ $card['label'] }}
                </div>
                <div style="font-weight:700;font-size:0.9rem;color:{{ $isActive ? '#047857' : ($hasValue ? '#1f2937' : '#d1d5db') }};font-variant-numeric:tabular-nums;">
                    Rp {{ number_format($card['value'], 0, ',', '.') }}
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── TAB SECTION ─────────────────────────────────────────────────── --}}
    @php
        $tabs = [
            'transfer'             => 'Transfer',
            'cash'                 => 'Cash',
            'pengeluaran'          => 'Pengeluaran',
            'kashariini'           => 'Kas Admin',
            'gabungan'             => 'Gabungan',
            
            'pendapatan_yayasan'   => 'Pendapatan Yayasan',
            'pengeluaran_yayasan'  => 'Pengeluaran Yayasan',
            'yayasan'              => 'Gabungan Yayasan',
            'semua'                => 'Gabungan Semua (Yayasan & Non Yayasan)',
        ];
    @endphp
    <!-- 'non_yayasan'          => 'Gabungan Non Yayasan', -->
    <div style="background:#fff;border-radius:1rem;border:1px solid #e5e7eb;box-shadow:0 1px 3px rgba(0,0,0,0.06);overflow:hidden;">

        {{-- Tab selector --}}
        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;border-bottom:1px solid #f3f4f6;background:#fafafa;padding:0.7rem 1.1rem;">
            <label for="tab-select" style="font-size:0.78rem;font-weight:600;color:#6b7280;white-space:nowrap;">Pilih Tab</label>
            <select id="tab-select" wire:model.live="activeTab"
                style="border:1px solid #d1d5db;border-radius:0.5rem;padding:0.5rem 0.75rem;font-size:0.8rem;background:#fff;color:#374151;min-width:16rem;cursor:pointer;">
                @foreach($tabs as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Isi tabel --}}
        @php
            $rows = match ($activeTab) {
                'transfer'             => $this->entriesTransfer,
                'cash'                 => $this->entriesCash,
                'pengeluaran'          => $this->entriesKredit,
                'kashariini'           => $this->entriesKasHariIni,
                'gabungan'             => $this->entriesGabungan,
                'non_yayasan'          => $this->entriesNonYayasan,
                'pendapatan_yayasan'   => $this->entriesPendapatanYayasan,
                'pengeluaran_yayasan'  => $this->entriesPengeluaranYayasan,
                'yayasan'              => $this->entriesYayasan,
                'semua'                => $this->entriesSemua,
                default                => [],
            };
            $tabLabel = $tabs[$activeTab] ?? 'Gabungan';
            $combinedTabs = ['gabungan', 'non_yayasan', 'yayasan', 'semua'];
        @endphp

        @if(empty($rows))
            <div style="padding:3.5rem 1rem;text-align:center;">
                <div style="font-size:2rem;margin-bottom:0.5rem;">📭</div>
                <div style="font-weight:600;color:#374151;margin-bottom:0.25rem;">
                    Belum ada data {{ $tabLabel }} pada rentang tanggal ini
                </div>
                <div style="font-size:0.8rem;color:#9ca3af;">
                    Transaksi masuk/keluar diinput otomatis dari pembayaran &amp; input jurnal di <strong>Kas Harian</strong>
                </div>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="k-grid-table" style="width:100%;border-collapse:collapse;font-size:0.875rem;">
                    <thead>
                        <tr style="background:#1f2937;color:#fff;">
                            <th style="padding:0.65rem 1rem;text-align:center;width:2.5rem;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">NO</th>
                            <th style="padding:0.65rem 1rem;text-align:left;width:7rem;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">TANGGAL</th>
                            <th style="padding:0.65rem 1rem;text-align:left;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">KETERANGAN</th>
                            <th style="padding:0.65rem 1rem;text-align:left;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">AKUN</th>
                            @if(in_array($activeTab, array_merge(['transfer'], $combinedTabs)))
                                <th style="padding:0.65rem 1rem;text-align:left;width:9rem;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">REKENING TUJUAN</th>
                            @endif
                            <th style="padding:0.65rem 1rem;text-align:right;width:9rem;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">DEBIT</th>
                            <th style="padding:0.65rem 1rem;text-align:right;width:9rem;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;">KREDIT</th>
                            @if(in_array($activeTab, array_merge(['kashariini'], $combinedTabs)))
                                <th style="padding:0.65rem 1rem;text-align:right;width:10rem;font-size:0.7rem;font-weight:600;letter-spacing:0.05em;background:#374151;">SALDO</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr style="border-bottom:1px solid #f3f4f6;background:{{ $loop->index % 2 === 0 ? '#fff' : '#fafafa' }};">
                                <td style="padding:0.6rem 1rem;text-align:center;color:#9ca3af;font-size:0.75rem;">{{ $row['no'] }}</td>
                                <td style="padding:0.6rem 1rem;color:#6b7280;font-size:0.8rem;white-space:nowrap;">{{ $row['tanggal'] }}</td>
                                <td style="padding:0.6rem 1rem;color:#1f2937;">
                                    {{ $row['uraian'] }}
                                    @if (!empty($row['is_yayasan']))
                                        <span style="display:inline-block;margin-left:0.35rem;padding:0.05rem 0.45rem;border-radius:9999px;font-size:0.65rem;font-weight:700;background:#ede9fe;color:#6d28d9;">Yayasan</span>
                                    @endif
                                </td>
                                <td style="padding:0.6rem 1rem;color:#374151;font-size:0.8rem;">
                                    {{ $row['akun'] }}{{ $row['sub_kategori'] ? ' — ' . $row['sub_kategori'] : '' }}
                                </td>
                                @if(in_array($activeTab, array_merge(['transfer'], $combinedTabs)))
                                    <td style="padding:0.6rem 1rem;color:#374151;font-size:0.8rem;">
                                        {{ $row['rekening'] }}{{ $row['pengirim'] ? ' (' . $row['pengirim'] . ')' : '' }}
                                    </td>
                                @endif
                                <td style="padding:0.6rem 1rem;text-align:right;font-weight:600;color:#047857;font-variant-numeric:tabular-nums;">
                                    @if($row['debit'] > 0)
                                        {{ number_format($row['debit'], 0, ',', '.') }}
                                    @else
                                        <span style="color:#d1d5db;">—</span>
                                    @endif
                                </td>
                                <td style="padding:0.6rem 1rem;text-align:right;font-weight:600;color:#dc2626;font-variant-numeric:tabular-nums;">
                                    @if($row['kredit'] > 0)
                                        {{ number_format($row['kredit'], 0, ',', '.') }}
                                    @else
                                        <span style="color:#d1d5db;">—</span>
                                    @endif
                                </td>
                                @if(in_array($activeTab, array_merge(['kashariini'], $combinedTabs)))
                                    <td style="padding:0.6rem 1rem;text-align:right;font-weight:700;color:#1f2937;font-variant-numeric:tabular-nums;background:#f9fafb;">
                                        {{ number_format($row['saldo'], 0, ',', '.') }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="background:#1f2937;color:#fff;padding:0.85rem 1.25rem;display:flex;justify-content:space-between;align-items:center;">
                <span style="color:#9ca3af;font-size:0.8rem;">
                    Total <strong style="color:#34d399;">{{ $tabLabel }}</strong>
                    — {{ \Carbon\Carbon::parse($filterStart)->format('d M Y') }} s.d. {{ \Carbon\Carbon::parse($filterEnd)->format('d M Y') }}
                    &nbsp;({{ count($rows) }} transaksi)
                </span>
                <span style="font-weight:800;color:#34d399;font-size:1.05rem;font-variant-numeric:tabular-nums;">
                    Rp {{ number_format(match ($activeTab) {
                        'transfer'             => $this->totalTransfer,
                        'cash'                 => $this->totalCash,
                        'pengeluaran'          => $this->totalKredit,
                        'kashariini'           => $this->kasHariIni,
                        'non_yayasan'          => $this->totalNonYayasan,
                        'pendapatan_yayasan'   => $this->totalPendapatanYayasan,
                        'pengeluaran_yayasan'  => $this->totalPengeluaranYayasan,
                        'yayasan'              => $this->totalYayasan,
                        'semua'                => $this->totalSemua,
                        default                => $this->totalGabungan,
                    }, 0, ',', '.') }}
                </span>
            </div>
        @endif
    </div>

</div>
</x-filament-panels::page>