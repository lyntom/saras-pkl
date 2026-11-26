<?php

namespace App\Enums;

/** Jenis notifikasi WhatsApp yang tercatat di wa_logs (PRD Modul 4.7). */
enum JenisNotifikasi: string
{
    case SuratMasukBaru = 'surat_masuk_baru';
    case UndanganBaru = 'undangan_baru';
    case DisposisiBaru = 'disposisi_baru';
    case ReminderKehadiran = 'reminder_kehadiran';
    case ReminderLaporan = 'reminder_laporan';

    public function label(): string
    {
        return match ($this) {
            self::SuratMasukBaru => 'Surat Masuk Baru',
            self::UndanganBaru => 'Undangan Baru',
            self::DisposisiBaru => 'Disposisi Baru',
            self::ReminderKehadiran => 'Reminder Kehadiran',
            self::ReminderLaporan => 'Reminder Laporan',
        };
    }
}
