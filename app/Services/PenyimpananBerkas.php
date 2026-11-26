<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/** Mengaitkan perubahan database dengan siklus hidup file dalam satu operasi. */
class PenyimpananBerkas
{
    private array $baru = [];

    private array $lama = [];

    public function transaksi(Closure $aksi): mixed
    {
        $this->baru = [];
        $this->lama = [];

        try {
            $hasil = DB::transaction(function () use ($aksi) {
                $hasil = $aksi($this);
                if ($hasil === false) {
                    throw new RuntimeException('Perubahan data tidak dapat disimpan.');
                }

                return $hasil;
            });
        } catch (Throwable $e) {
            $this->bersihkan($this->baru);
            throw $e;
        }

        $this->bersihkan($this->lama);

        return $hasil;
    }

    public function simpan(UploadedFile $file, string $folder, string $field): string
    {
        $nama = Str::random(40).'.'.$file->extension();
        // Catat sebelum write agar file parsial juga dibersihkan saat write gagal.
        $this->baru[] = $folder.'/'.$nama;
        $path = $file->storeAs($folder, $nama, 'public');
        if (! $path) {
            throw ValidationException::withMessages([$field => 'Berkas gagal disimpan. Silakan coba kembali.']);
        }

        return $path;
    }

    public function ganti(?string $lama, UploadedFile $file, string $folder, string $field): string
    {
        $path = $this->simpan($file, $folder, $field);
        $this->hapusSetelahSimpan($lama);

        return $path;
    }

    public function hapusSetelahSimpan(?string $path): void
    {
        if (filled($path)) {
            $this->lama[] = $path;
        }
    }

    private function bersihkan(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                if (! Storage::disk('public')->delete($path)) {
                    Log::warning('Berkas tidak dapat dibersihkan.', ['path' => $path]);
                }
            } catch (Throwable $e) {
                // Cleanup tidak boleh menutupi error awal atau membatalkan data yang sudah tersimpan.
                report($e);
            }
        }
    }
}
