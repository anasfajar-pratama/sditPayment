<?php

namespace App\Http\Controllers;

use App\Exports\RingkasanKasHarianExport;
use App\Models\KasHarian;
use App\Traits\ExportsCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class KasRingkasanController extends Controller
{
    use ExportsCsv;

    public function cetakPdf(Request $request)
    {
        $start = $request->query('start', now()->toDateString());
        $end   = $request->query('end', now()->toDateString());

        $rows = KasHarian::with('akun')
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->orderBy('tanggal')->orderBy('id')
            ->get();

        $transfer  = $this->buildList($rows->filter(fn ($r) =>
            (float) ($r->debit ?? 0) > 0
            && $r->rekening_tujuan !== null
            && $r->rekening_tujuan !== 'Cash'));
        $cash      = $this->buildList($rows->filter(fn ($r) =>
            (float) ($r->debit ?? 0) > 0
            && ($r->rekening_tujuan === null || $r->rekening_tujuan === 'Cash')));
        $kredit    = $this->buildList($rows->filter(fn ($r) => (float) ($r->kredit ?? 0) > 0));

        $saldo     = 0.0;
        $gabungan  = [];
        foreach ($rows as $r) {
            $debitVal  = (float) ($r->debit  ?? 0);
            $kreditVal = (float) ($r->kredit ?? 0);
            $isCash    = $r->rekening_tujuan === null || $r->rekening_tujuan === 'Cash';

            if ($debitVal > 0 && $isCash) {
                $saldo += $debitVal;
                $gabungan[] = $this->mapRow($r, $saldo, count($gabungan) + 1);
            } elseif ($kreditVal > 0) {
                $saldo -= $kreditVal;
                $gabungan[] = $this->mapRow($r, $saldo, count($gabungan) + 1);
            }
        }

        $totalTransfer = (float) $transfer->sum('debit');
        $totalCash     = (float) $cash->sum('debit');
        $totalKredit   = (float) $kredit->sum('kredit');
        $kasHariIni    = $totalCash - $totalKredit;

        $data = compact(
            'start', 'end',
            'transfer', 'cash', 'kredit', 'gabungan',
            'totalTransfer', 'totalCash', 'totalKredit', 'kasHariIni',
        );

        $pdf = Pdf::loadView('pdf.kas-ringkasan', $data)->setPaper('a4', 'landscape');
        return $pdf->stream('kas-ringkasan-' . $start . '-to-' . $end . '.pdf');
    }

    public function exportCsv(Request $request)
    {
        $export = $this->buildExport($request);

        return $this->streamCsv(
            'rekap-kas-harian-' . $export['start'] . '-to-' . $export['end'] . '.csv',
            $export['headers'],
            $export['rows'],
        );
    }

    public function exportExcel(Request $request)
    {
        $export = $this->buildExport($request);

        return Excel::download(
            new RingkasanKasHarianExport(
                headings: $export['headers'],
                data: $export['rows'],
                judul: 'LAPORAN REKAP KAS HARIAN — ' . strtoupper($export['tabLabel']),
                periode: Carbon::parse($export['start'])->format('d M Y')
                    . ' — ' . Carbon::parse($export['end'])->format('d M Y'),
                totalDebit: $export['totalDebit'],
                totalKredit: $export['totalKredit'],
            ),
            'rekap-kas-harian-' . $export['tab'] . '-' . $export['start'] . '-to-' . $export['end'] . '.xlsx',
        );
    }

    private function buildExport(Request $request): array
    {
        $start = $request->query('start', now()->toDateString());
        $end   = $request->query('end', now()->toDateString());
        $tab   = $request->query('tab', 'gabungan');

        $rows = KasHarian::with('akun')
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->orderBy('tanggal')->orderBy('id')
            ->get();

        $rowsSekolah = $rows->filter(fn ($r) => ! $r->is_yayasan)->values();

        $kashariini = [];
        $gabungan   = [];
        $semua      = [];
        $saldoK     = 0.0;
        $saldoG     = 0.0;
        $saldoS     = 0.0;

        foreach ($rowsSekolah as $r) {
            $debit  = (float) ($r->debit  ?? 0);
            $kredit = (float) ($r->kredit ?? 0);
            $isCash = $r->rekening_tujuan === null || $r->rekening_tujuan === 'Cash';

            if ($debit > 0) {
                $saldoG += $debit;
                if ($isCash) {
                    $saldoK += $debit;
                    $kashariini[] = $this->mapRow($r, $saldoK, count($kashariini) + 1);
                }
                $gabungan[] = $this->mapRow($r, $saldoG, count($gabungan) + 1);
            } elseif ($kredit > 0) {
                $saldoK -= $kredit;
                $saldoG -= $kredit;
                $kashariini[] = $this->mapRow($r, $saldoK, count($kashariini) + 1);
                $gabungan[]   = $this->mapRow($r, $saldoG, count($gabungan) + 1);
            }
        }

        foreach ($rows as $r) {
            $debit  = (float) ($r->debit  ?? 0);
            $kredit = (float) ($r->kredit ?? 0);

            if ($debit > 0) {
                $saldoS += $debit;
                $semua[] = $this->mapRow($r, $saldoS, count($semua) + 1);
            } elseif ($kredit > 0) {
                $saldoS -= $kredit;
                $semua[] = $this->mapRow($r, $saldoS, count($semua) + 1);
            }
        }

        $transfer = $this->buildList($rowsSekolah->filter(fn ($r) =>
            (float) ($r->debit ?? 0) > 0
            && $r->rekening_tujuan !== null
            && $r->rekening_tujuan !== 'Cash'));
        $cash     = $this->buildList($rowsSekolah->filter(fn ($r) =>
            (float) ($r->debit ?? 0) > 0
            && ($r->rekening_tujuan === null || $r->rekening_tujuan === 'Cash')));
        $kredit   = $this->buildList($rowsSekolah->filter(fn ($r) => (float) ($r->kredit ?? 0) > 0));

        $pendapatanYayasan   = $this->buildList($rows->filter(fn ($r) => $r->is_yayasan && (float) ($r->debit ?? 0) > 0));
        $pengeluaranYayasan  = $this->buildList($rows->filter(fn ($r) => $r->is_yayasan && (float) ($r->kredit ?? 0) > 0));

        $yayasan    = [];
        $nonYayasan = [];
        $saldoY     = 0.0;
        $saldoN     = 0.0;

        foreach ($rows as $r) {
            $debit  = (float) ($r->debit  ?? 0);
            $kredit = (float) ($r->kredit ?? 0);

            if ($r->is_yayasan) {
                if ($debit > 0) {
                    $saldoY += $debit;
                    $yayasan[] = $this->mapRow($r, $saldoY, count($yayasan) + 1);
                } elseif ($kredit > 0) {
                    $saldoY -= $kredit;
                    $yayasan[] = $this->mapRow($r, $saldoY, count($yayasan) + 1);
                }
            } else {
                if ($debit > 0) {
                    $saldoN += $debit;
                    $nonYayasan[] = $this->mapRow($r, $saldoN, count($nonYayasan) + 1);
                } elseif ($kredit > 0) {
                    $saldoN -= $kredit;
                    $nonYayasan[] = $this->mapRow($r, $saldoN, count($nonYayasan) + 1);
                }
            }
        }

        $tabs = [
            'transfer'             => 'Transfer',
            'cash'                 => 'Cash',
            'pengeluaran'          => 'Pengeluaran',
            'kashariini'           => 'Kas Admin',
            'gabungan'             => 'Gabungan',
            'non_yayasan'          => 'Gabungan Non Yayasan',
            'pendapatan_yayasan'   => 'Pendapatan Yayasan',
            'pengeluaran_yayasan'  => 'Pengeluaran Yayasan',
            'yayasan'              => 'Gabungan Yayasan',
            'semua'                => 'Gabungan Semua (Yayasan & Non Yayasan)',
        ];

        $transferHeaders = ['No', 'Tanggal', 'Keterangan', 'Akun', 'Rekening Tujuan', 'Pengirim', 'Debit', 'Kredit'];
        $transferKeys    = ['no', 'tanggal', 'uraian', 'akun', 'rekening', 'pengirim', 'debit', 'kredit'];

        $simpleHeaders = ['No', 'Tanggal', 'Keterangan', 'Akun', 'Debit', 'Kredit'];
        $simpleKeys    = ['no', 'tanggal', 'uraian', 'akun', 'debit', 'kredit'];

        $kasAdminHeaders = ['No', 'Tanggal', 'Keterangan', 'Akun', 'Debit', 'Kredit', 'Saldo'];
        $kasAdminKeys    = ['no', 'tanggal', 'uraian', 'akun', 'debit', 'kredit', 'saldo'];

        $saldoHeaders = ['No', 'Tanggal', 'Keterangan', 'Akun', 'Rekening Tujuan', 'Debit', 'Kredit', 'Saldo'];
        $saldoKeys    = ['no', 'tanggal', 'uraian', 'akun', 'rekening', 'debit', 'kredit', 'saldo'];

        [$headers, $keys, $list] = match ($tab) {
            'transfer'             => [$transferHeaders, $transferKeys, $transfer],
            'cash'                 => [$simpleHeaders, $simpleKeys, $cash],
            'pengeluaran'          => [$simpleHeaders, $simpleKeys, $kredit],
            'kashariini'           => [$kasAdminHeaders, $kasAdminKeys, $kashariini],
            'pendapatan_yayasan'   => [$simpleHeaders, $simpleKeys, $pendapatanYayasan],
            'pengeluaran_yayasan'  => [$simpleHeaders, $simpleKeys, $pengeluaranYayasan],
            'yayasan'              => [$saldoHeaders, $saldoKeys, $yayasan],
            'non_yayasan'          => [$saldoHeaders, $saldoKeys, $nonYayasan],
            'semua'                => [$saldoHeaders, $saldoKeys, $semua],
            default                => [$saldoHeaders, $saldoKeys, $gabungan],
        };

        $out = collect($list)
            ->map(fn ($r) => array_map(fn ($k) => $r[$k] ?? '', $keys))
            ->values()
            ->all();

        return [
            'start'       => $start,
            'end'         => $end,
            'tab'         => $tab,
            'tabLabel'    => $tabs[$tab] ?? $tab,
            'headers'     => $headers,
            'rows'        => $out,
            'totalDebit'  => (float) collect($list)->sum('debit'),
            'totalKredit' => (float) collect($list)->sum('kredit'),
        ];
    }

    private function buildList(Collection $rows): Collection
    {
        $no = 1;
        return $rows->map(function ($r) use (&$no) {
            return $this->mapRow($r, null, $no++);
        })->values();
    }

    private function mapRow($r, ?float $saldo, int $no): array
    {
        return [
            'no'           => $no,
            'tanggal'      => $r->tanggal->format('d M Y'),
            'uraian'       => $r->uraian,
            'akun'         => $r->akun?->nama_akun ?? '—',
            'sub_kategori' => $r->sub_kategori,
            'rekening'     => $r->rekening_tujuan,
            'pengirim'     => $r->nama_rekening_pengirim,
            'debit'        => (float) ($r->debit ?? 0),
            'kredit'       => (float) ($r->kredit ?? 0),
            'saldo'        => $saldo,
        ];
    }
}
