<?php

namespace App\Filament\Resources\SiswaResource\Pages;

use App\Exports\CalonSiswaPembayaranExport;
use App\Exports\CalonSiswaTemplateExport;
use App\Filament\Resources\SiswaResource;
use App\Imports\CalonSiswaImport;
use App\Models\Pembayaran;
use App\Models\Siswa;
use App\Models\SiswaKelasHistory;
use App\Models\Tagihan;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListCalonSiswa extends ListRecords
{
    protected static string $resource = SiswaResource::class;

    protected function getTableQuery(): Builder
    {
        return Siswa::query()
            ->where('is_calon', 1)
            ->with(['tagihanPendaftaran.pembayarans']);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex(),

                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('calon_jenis')
                    ->label('Jenjang Pendidikan')
                    ->badge()
                    ->color(fn ($state) => match (strtolower($state ?? '')) {
                        'sd'   => 'success',
                        'smp'  => 'info',
                        'dta'  => 'warning',
                        'paud' => 'danger',
                        'tk'   => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => strtoupper($state ?? '')),

                TextColumn::make('calon_tingkat')
                    ->label('Tingkat Tujuan')
                    ->formatStateUsing(fn ($state, $record) => static::formatTingkat($state, $record->calon_jenis)),

                TextColumn::make('nominal_tagihan')
                    ->label('Nominal Tagihan')
                    ->state(fn (Siswa $record): ?float => $record->tagihanPendaftaran ? (float) $record->tagihanPendaftaran->nominal_tagihan : null)
                    ->formatStateUsing(fn ($state): string => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->placeholder('-'),

                TextColumn::make('total_bayar')
                    ->label('Total Bayar')
                    ->state(fn (Siswa $record): ?float => $record->tagihanPendaftaran ? (float) $record->tagihanPendaftaran->pembayarans->sum('nominal') : null)
                    ->formatStateUsing(fn ($state): string => 'Rp ' . number_format((float) $state, 0, ',', '.'))
                    ->placeholder('-'),

                TextColumn::make('tagihan_status')
                    ->label('Status Pembayaran Biaya Masuk')
                    ->badge()
                    ->state(function (Siswa $record): string {
                        $t = $record->tagihanPendaftaran;
                        if (! $t) return 'belum_bayar';
                        if ($t->status === 'lunas') return 'lunas';
                        return $t->pembayarans->isNotEmpty() ? 'cicilan' : 'belum_bayar';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'lunas'       => 'success',
                        'cicilan'     => 'warning',
                        'belum_bayar' => 'danger',
                        default       => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'lunas'       => 'Lunas',
                        'cicilan'     => 'Cicilan (Sebagian)',
                        'belum_bayar' => 'Belum Bayar',
                        default       => ucfirst($state),
                    })
                    ->icon('heroicon-m-clock')
                    ->iconPosition(IconPosition::After)
                    ->tooltip('Klik untuk melihat riwayat & cetak bukti pembayaran')
                    ->action(
                        TableAction::make('riwayat_biaya_masuk')
                            ->modalHeading(fn (Siswa $record): string => 'Riwayat Pembayaran Biaya Masuk — ' . $record->nama)
                            ->modalWidth('3xl')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                            ->modalContent(fn (Siswa $record) => view(
                                'filament.modals.riwayat-pembayaran-calon',
                                $this->riwayatBiayaMasukData($record),
                            )),
                    ),
            ])
            ->defaultSort('nama', 'asc');
    }

    public static function formatTingkat(?int $tingkat, ?string $jenjang): string
    {
        if ($tingkat === null) return '-';
        return match ($jenjang) {
            'sd'   => "Kelas {$tingkat}",
            'smp'  => "Kelas {$tingkat}",
            'dta'  => "Tingkat {$tingkat}",
            'paud' => $tingkat === 1 ? 'A' : 'B',
            'tk'   => $tingkat === 1 ? 'A' : 'B',
            default => (string) $tingkat,
        };
    }

    protected function riwayatBiayaMasukData(Siswa $siswa): array
    {
        $tagihan = $siswa->tagihanPendaftaran;

        $pembayarans = Pembayaran::with('jenisPembayaran')
            ->where('siswa_id', $siswa->id)
            ->where('jenis_pembayaran_id', 1)
            ->orderBy('tanggal_bayar')
            ->orderBy('id')
            ->get();

        $totalTerbayar = (float) $pembayarans->sum('nominal');
        $sisaTagihan   = ($tagihan && $tagihan->status !== 'lunas') ? (float) $tagihan->nominal_tagihan : 0.0;

        $jenjangLabel = strtoupper($siswa->calon_jenis ?? '');
        $tingkatLabel = static::formatTingkat($siswa->calon_tingkat, $siswa->calon_jenis);

        return [
            'siswa'         => $siswa,
            'tagihan'       => $tagihan,
            'pembayarans'   => $pembayarans,
            'totalTerbayar' => $totalTerbayar,
            'sisaTagihan'   => $sisaTagihan,
            'totalTagihan'  => $totalTerbayar + $sisaTagihan,
            'jenjangLabel'  => $jenjangLabel,
            'tingkatLabel'  => $tingkatLabel,
        ];
    }

    public function getTitle(): string
    {
        return 'Calon Siswa';
    }

    public function getBreadcrumbs(): array
    {
        return [
            '#' => 'Calon Siswa',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_report')
                ->label('Export Excel')
                ->color('success')
                ->icon('heroicon-o-document-arrow-down')
                ->modalHeading('Export Report Pembayaran Calon Siswa')
                ->modalDescription('Pilih tahun untuk memisahkan data pembayaran.')
                ->modalWidth('sm')
                ->form([
                    Select::make('tahun')
                        ->label('Tahun')
                        ->options(fn () => Pembayaran::where('jenis_pembayaran_id', 1)
                            ->distinct()
                            ->orderByDesc('tahun')
                            ->pluck('tahun', 'tahun')
                            ->toArray())
                        ->native(false)
                        ->placeholder('Pilih tahun')
                        ->required(),
                ])
                ->action(function (array $data) {
                    return Excel::download(
                        new CalonSiswaPembayaranExport((int) $data['tahun']),
                        'report-pembayaran-calon-' . $data['tahun'] . '.xlsx',
                    );
                }),

            // Action::make('download_template')
            //     ->label('Download Template')
            //     ->color('gray')
            //     ->icon('heroicon-o-arrow-down-tray')
            //     ->url(route('calon-siswa.template'))
            //     ->openUrlInNewTab(),

            Action::make('import_excel')
                ->label('Import Excel')
                ->color('info')
                ->icon('heroicon-o-document-arrow-up')
                ->modalHeading('Import Calon Siswa dari Excel')
                ->modalWidth('xl')
                ->form([
                    \Filament\Forms\Components\View::make('filament.components.import-notes'),
                    FileUpload::make('file')
                        ->label('Pilih File Excel')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                            'application/csv',
                        ])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required()
                        ->helperText('Format: .xlsx, .xls, .csv — Maks 5MB | Maks 500 baris data'),
                ])
                ->action(function (array $data): void {
                    $this->processImport($data['file']);
                }),

            Action::make('proses_masuk_kelas')
                ->label('Proses Masuk Kelas')
                ->color('success')
                ->icon('heroicon-o-arrow-right-circle')
                ->modalHeading('Proses Masuk Kelas')
                ->modalDescription('Pilih jenjang, lalu tentukan kelas tujuan untuk setiap calon siswa yang sudah membayar biaya masuk (lunas atau sebagian). Calon yang kelasnya dikosongkan akan tetap berada di antrean calon.')
                ->modalWidth('3xl')
                ->form([
                    Select::make('tahun_ajaran_masuk')
                        ->label('Tahun Ajaran Masuk')
                        ->options(function (): array {
                            $start = (int) explode('/', $this->getTahunAjaranBerjalan())[0];

                            return [
                                $start     => $start . '/' . ($start + 1),
                                $start + 1 => ($start + 1) . '/' . ($start + 2),
                            ];
                        })
                        ->default(fn () => $this->getTahunAjaranBerjalan())
                        ->required()
                        ->native(false)
                        ->helperText('Tahun ajaran saat siswa mulai bersekolah — menentukan angkatan tarif SPP.'),

                    Select::make('calon_jenis')
                        ->label('Jenjang')
                        ->options(fn () => $this->getCalonJenjangOptions())
                        ->required()
                        ->live()
                        ->native(false)
                        ->placeholder('Pilih jenjang')
                        ->afterStateUpdated(function ($state, Set $set): void {
                            $items = [];
                            if ($state) {
                                $calonList = Siswa::where('is_calon', 1)
                                    ->where('calon_jenis', $state)
                                    ->whereHas('tagihanPendaftaran', fn ($q) => $q->whereHas('pembayaran'))
                                    ->orderBy('nama')
                                    ->get(['id', 'nama', 'calon_tingkat']);
                                foreach ($calonList as $c) {
                                    $items[] = [
                                        'calon_id'      => $c->id,
                                        'nama'          => $c->nama,
                                        'calon_tingkat' => $c->calon_tingkat,
                                        'calon_jenis'   => $state,
                                        'kelas'         => '',
                                    ];
                                }
                            }
                            $set('calon_items', $items);
                        }),

                    Repeater::make('calon_items')
                        ->label('Calon Siswa yang sudah membayar Biaya Masuk')
                        ->schema([
                            Hidden::make('calon_id'),
                            Hidden::make('calon_tingkat'),
                            Hidden::make('calon_jenis'),
                            TextInput::make('nama')
                                ->label('Nama')
                                ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-50']),
                            Select::make('kelas')
                                ->label('Kelas Tujuan')
                                ->options(function (Get $get) {
                                    $jenjang = $get('calon_jenis');
                                    $tingkat = $get('calon_tingkat');
                                    if (! $jenjang || ! $tingkat) return [];
                                    return $this->getKelasForTingkat($jenjang, (int) $tingkat);
                                })
                                ->native(false)
                                ->placeholder('Pilih kelas'),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false),
                ])
                ->action(function (array $data): void {
                    $this->prosesCalonItems(
                        $data['calon_items'] ?? [],
                        $data['tahun_ajaran_masuk'] ?? null,
                    );
                }),

            CreateAction::make()->label('Tambah Calon Siswa'),
        ];
    }

    protected function getCalonJenjangOptions(): array
    {
        $list = Siswa::where('is_calon', 1)
            ->whereNotNull('calon_jenis')
            ->whereNotNull('calon_tingkat')
            ->distinct()->pluck('calon_jenis')->toArray();
        return array_combine($list, array_map('strtoupper', $list));
    }

    protected function getKelasForTingkat(string $jenjang, int $tingkat): array
    {
        $map = ['sd' => 'SD', 'smp' => 'SMP', 'dta' => 'DTA', 'paud' => 'PAUD', 'tk' => 'PAUD'];
        $normalized = $map[strtolower($jenjang)] ?? null;
        if (! $normalized) return [];
        $all = SiswaResource::getKelasOptions($normalized);

        if (in_array(strtolower($jenjang), ['paud', 'tk'])) {
            $label = $tingkat === 1 ? 'A' : 'B';
            return array_filter($all, fn ($key) => $key === $label, ARRAY_FILTER_USE_KEY);
        }

        $prefix = (string) $tingkat;
        return array_filter($all, fn ($key) => str_starts_with($key, $prefix), ARRAY_FILTER_USE_KEY);
    }

    protected function prosesCalonItems(array $items, ?string $tahunAjaran = null): void
    {
        if (empty($items)) {
            Notification::make()->title('Tidak ada data calon siswa')->danger()->send();
            return;
        }

        $tahunAjaran = $tahunAjaran ?: $this->getTahunAjaranBerjalan();
        $parts       = explode('/', $tahunAjaran);
        $tahunMulai  = (int) ($parts[0] ?? now()->year);
        $jenisMap    = ['sd' => 'SD', 'smp' => 'SMP', 'dta' => 'DTA', 'paud' => 'PAUD', 'tk' => 'PAUD'];
        $sukses      = 0;

        foreach ($items as $item) {
            if (empty($item['kelas']) || empty($item['calon_id'])) continue;

            $siswa = Siswa::find($item['calon_id']);
            if (! $siswa || ! $siswa->is_calon) continue;

            $kelas        = $item['kelas'];
            $jenisSekolah = $jenisMap[strtolower($siswa->calon_jenis)] ?? 'SD';
            $tingkat      = in_array(strtolower($siswa->calon_jenis), ['paud', 'tk'])
                ? (int) $siswa->calon_tingkat
                : (int) $kelas;

            $isEntryKelas = $jenisSekolah === 'PAUD'
                || ($jenisSekolah === 'SD'  && str_starts_with($kelas, '1'))
                || ($jenisSekolah === 'SMP' && str_starts_with($kelas, '7'));

            $siswa->update([
                'is_calon' => false,
                'angkatan' => $siswa->angkatan ?: $tahunMulai,
            ]);

            SiswaKelasHistory::create([
                'siswa_id'      => $siswa->id,
                'kelas'         => $kelas,
                'tingkat'       => $tingkat,
                'jenis_sekolah' => $jenisSekolah,
                'tahun_ajaran'  => $tahunAjaran,
                'tahun_mulai'   => $tahunMulai,
                'mutasi'        => $isEntryKelas ? 'naik' : 'pindah_masuk',
                'is_current'    => true,
                'created_by'    => auth()->id() ?? 1,
            ]);

            $sukses++;
        }

        if ($sukses === 0) {
            Notification::make()
                ->title('Tidak ada kelas yang dipilih, tidak ada calon yang diproses')
                ->warning()->send();
            return;
        }

        Notification::make()
            ->title("{$sukses} calon siswa berhasil diproses menjadi siswa kelas")
            ->success()->send();
    }

    protected function getTahunAjaranBerjalan(): string
    {
        $now   = now();
        $start = $now->month >= 7 ? $now->year : $now->year - 1;
        return "{$start}/" . ($start + 1);
    }

    protected function processImport($file): void
    {
        $tmpPath = $file->store('tmp-imports');
        $fullPath = Storage::path($tmpPath);

        $import = new CalonSiswaImport();
        try {
            Excel::import($import, $fullPath);

            if (! empty($import->errors)) {
                foreach ($import->errors as $error) {
                    Notification::make()
                        ->title('Gagal')
                        ->body($error)
                        ->danger()
                        ->send();
                }
                return;
            }

            Notification::make()
                ->title("Berhasil! {$import->imported} calon siswa berhasil diimport.")
                ->success()
                ->send();

            $this->resetTable();
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            foreach ($failures as $failure) {
                $row = $failure->row();
                $errors = implode(', ', $failure->errors());
                Notification::make()
                    ->title("Baris {$row}")
                    ->body($errors)
                    ->danger()
                    ->send();
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal mengimport file')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            if (isset($tmpPath) && Storage::exists($tmpPath)) {
                Storage::delete($tmpPath);
            }
        }
    }

    // ─── Tab per jenjang ─────────────────────────────────────────────────────

    public function getTabs(): array
    {
        $jenjangList = [
            'semua' => ['label' => 'Semua',  'db' => null,   'color' => 'gray'],
            'sd'    => ['label' => 'SD',     'db' => 'sd',   'color' => 'success'],
            'smp'   => ['label' => 'SMP',    'db' => 'smp',  'color' => 'info'],
            'dta'   => ['label' => 'DTA',    'db' => 'dta',  'color' => 'warning'],
            'paud'  => ['label' => 'PAUD',   'db' => 'paud', 'color' => 'danger'],
            'tk'    => ['label' => 'TK',     'db' => 'tk',   'color' => 'gray'],
        ];

        $tabs = [];

        foreach ($jenjangList as $key => $cfg) {
            $count = $cfg['db'] === null
                ? Siswa::where('is_calon', 1)->count()
                : Siswa::where('is_calon', 1)->where('calon_jenis', $cfg['db'])->count();

            $tab = Tab::make($cfg['label'])
                ->badge($count)
                ->badgeColor($cfg['color']);

            if ($cfg['db'] !== null) {
                $jenjangDb = $cfg['db'];
                $tab->modifyQueryUsing(
                    fn (Builder $query) => $query->where('calon_jenis', $jenjangDb)
                );
            }

            $tabs[$key] = $tab;
        }

        return $tabs;
    }
}
