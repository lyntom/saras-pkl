<?php

namespace App\Support;

/**
 * Utilitas normalisasi & validasi nomor WhatsApp Indonesia.
 *
 * Fonnte dan sebagian besar WA Gateway Indonesia mengharapkan format
 * 62xxxxxxxxxx (hanya digit, tanpa tanda +, spasi, atau strip).
 * Kelas ini menerima berbagai format masukan umum (08xxx, +62xxx, 62xxx)
 * dan mengembalikan format bersih yang siap dikirim ke provider.
 *
 * Dipakai di:
 *   - FormRequest (prepareForValidation) → normalisasi sebelum validasi.
 *   - User model (mutator)              → jaring pengaman saat set langsung.
 *   - WaNotifier                        → validasi sebelum kirim.
 */
class NomorWhatsapp
{
    /**
     * Pola regex nomor WA Indonesia yang sudah dinormalisasi.
     * 62 + 8–13 digit berikutnya (total 10–15 digit).
     */
    public const PATTERN = '/^62[0-9]{8,13}$/';

    /**
     * Normalisasi nomor WA dari berbagai format ke 62xxxxxxxxxx.
     *
     * Contoh transformasi:
     *   '0812-3456-7890'    → '6281234567890'
     *   '+62 812 3456 7890' → '6281234567890'
     *   '62812345678'       → '62812345678'
     *   '8123456789'        → '628123456789'
     *   null / ''           → null
     */
    public static function normalisasi(?string $nomor): ?string
    {
        if (blank($nomor)) {
            return null;
        }

        // Buang semua karakter non-digit.
        $digit = (string) preg_replace('/\D/', '', $nomor);

        if ($digit === '') {
            return null;
        }

        // 08xxx → 628xxx
        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        }
        // 8xxx (tanpa awalan 0 atau 62) → 628xxx
        elseif (str_starts_with($digit, '8')) {
            $digit = '62'.$digit;
        }

        return $digit;
    }

    /**
     * Apakah nomor (sudah dinormalisasi) valid untuk dikirim pesan WA?
     */
    public static function valid(?string $nomor): bool
    {
        if (blank($nomor)) {
            return false;
        }

        return (bool) preg_match(self::PATTERN, $nomor);
    }
}
