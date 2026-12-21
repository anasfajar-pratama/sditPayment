<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterBiaya extends Model
{
    public const COHORT_PRICING_START = 2027;

    protected $table = 'biaya_master';

    protected $fillable = [
        'tahun', 'nominal_spp', 'nominal_daftar_ulang',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'nominal_spp' => 'float',
        'nominal_daftar_ulang' => 'float',
    ];

    public static function nominalSppAngkatan(?int $angkatan): float
    {
        if ($angkatan !== null) {
            $row = static::where('tahun', $angkatan)->first();

            if ($row) {
                return (float) $row->nominal_spp;
            }

            $row = static::where('tahun', '<=', $angkatan)
                ->orderByDesc('tahun')
                ->first();

            if ($row) {
                return (float) $row->nominal_spp;
            }
        }

        $oldest = static::orderBy('tahun')->first();

        return (float) ($oldest->nominal_spp ?? 0);
    }

    public static function nominalDaftarUlang(int $tahunTarget): float
    {
        $row = static::where('tahun', $tahunTarget)->first()
            ?? static::where('tahun', '<=', $tahunTarget)->orderByDesc('tahun')->first()
            ?? static::orderBy('tahun')->first();

        return (float) ($row->nominal_daftar_ulang ?? 0);
    }

    public static function sppUntukSiswa(Siswa $siswa, int $tahunAjaranMulai): float
    {
        if ($tahunAjaranMulai < self::COHORT_PRICING_START) {
            $row = static::where('tahun', $tahunAjaranMulai)->first();

            return (float) ($row->nominal_spp ?? 0);
        }

        return static::nominalSppAngkatan($siswa->angkatanEfektif());
    }
}
