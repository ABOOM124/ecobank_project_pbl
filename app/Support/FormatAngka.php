<?php

namespace App\Support;

/**
 * Helper sederhana untuk memformat angka berat sampah bergaya Indonesia (koma untuk desimal).
 */
class FormatAngka
{
    /**
     * Memformat angka berat desimal tanpa angka nol berlebih di belakang koma, contoh: `2,5` atau `10`.
     */
    public static function berat(float $berat): string
    {
        $hasil = number_format($berat, 2, ',', '.');
        $hasil = rtrim($hasil, '0');
        $hasil = rtrim($hasil, ',');

        if ($hasil === '') {
            return '0';
        }

        return $hasil;
    }

    /**
     * Memformat angka berat lengkap dengan satuan `kg`, contoh: `2,5 kg`.
     */
    public static function beratKg(float $berat): string
    {
        return self::berat($berat).' kg';
    }
}
