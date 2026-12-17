<?php

namespace App\Support;

class Format
{
    /** Format angka ke locale Indonesia (mis. 1.234,56) tanpa nol desimal berlebih. */
    public static function number(mixed $val, int $decimals = 2): string
    {
        if ($val === null || $val === '' || ! is_numeric($val)) {
            return '-';
        }
        $num = (float) $val;
        if (is_nan($num)) {
            return '-';
        }
        $formatted = number_format($num, $decimals, ',', '.');
        if ($decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    public static function delta(mixed $val, int $decimals = 2): string
    {
        if ($val === null || $val === '' || ! is_numeric($val)) {
            return '0%';
        }
        $num = (float) $val;
        $prefix = $num > 0 ? '+' : '';

        return $prefix.self::number($num, $decimals).'%';
    }

    /** Sanitasi judul indikator untuk tampilan publik (port cleanDisplayTitle). */
    public static function cleanTitle(string $rawTitle): string
    {
        if ($rawTitle === '') {
            return '';
        }
        $s = trim($rawTitle);

        $typoFixes = [
            '/\bderah\b/i' => 'daerah',
            '/\bkabupuaten\b/i' => 'kabupaten',
        ];
        foreach ($typoFixes as $re => $replacement) {
            $s = preg_replace_callback($re, function (array $m) use ($replacement) {
                $match = $m[0];

                return mb_strtoupper(mb_substr($match, 0, 1)) === mb_substr($match, 0, 1)
                    ? mb_strtoupper(mb_substr($replacement, 0, 1)).mb_substr($replacement, 1)
                    : $replacement;
            }, $s) ?? $s;
        }
        $s = preg_replace('/\bEkslusif\b/i', 'Eksklusif', $s) ?? $s;
        $s = preg_replace('/\bIMPELEMENTASI\b/i', 'Implementasi', $s) ?? $s;

        // Rentang tahun dengan teks penghubung
        $s = preg_replace('/\b(?:Tahun|Thn|Th\.?)\s*(?:19|20)\d{2}\s*(?:[-–—\/]|s\.?d\.?|dan|sampai dengan)\s*(?:19|20)\d{2}\b/i', ' ', $s) ?? $s;
        $s = preg_replace('/\b(?:19|20)\d{2}\s*(?:[-–—\/]|s\.?d\.?|dan|sampai dengan)\s*(?:19|20)\d{2}\b/i', ' ', $s) ?? $s;

        // Tahun tunggal dengan awalan
        $s = preg_replace('/\b(?:Tahun|Thn|Th\.?)\s*(?:19|20)\d{2}\b/i', ' ', $s) ?? $s;

        // Angka tahun mandiri 4-digit
        $s = preg_replace('/\b(?:19|20)\d{2}\b/', ' ', $s) ?? $s;

        // Semester / Triwulan / Kuartal / Bulan
        $s = preg_replace('/\bSemester\s*[12I|V]+(?:\s*[-–—]\s*)?/i', ' ', $s) ?? $s;
        $s = preg_replace('/\bTriwulan\s*[1-4I|V]+(?:\s*[-–—]\s*)?/i', ' ', $s) ?? $s;
        $s = preg_replace('/\bKuartal\s*[1-4I|V]+(?:\s*[-–—]\s*)?/i', ' ', $s) ?? $s;
        $s = preg_replace('/\bBulan\s+(?:Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\b/i', ' ', $s) ?? $s;

        // Rapikan tanda baca menggantung & spasi berlebih
        $s = preg_replace('/\s*[-–—_:,.\/\\\\]+\s*$/u', '', $s) ?? $s;
        $s = preg_replace('/^\s*[-–—_:,.\/\\\\]+\s*/u', '', $s) ?? $s;
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        $s = trim($s);

        return $s !== '' ? $s : trim($rawTitle);
    }

    public static function snippet(string $text, int $max = 120): string
    {
        if ($text === '' || mb_strlen($text) <= $max) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $max - 1)).'…';
    }
}
