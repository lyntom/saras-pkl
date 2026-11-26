<?php

namespace App\Http\Requests\Pengguna;

use App\Enums\Role;
use App\Models\Bidang;
use App\Models\SubBagian;
use App\Support\JabatanPengguna;
use Illuminate\Validation\Rule;

trait ValidasiPenempatan
{
    protected function siapkanPenempatan(): void
    {
        $roleInput = $this->input('role');
        $role = is_string($roleInput) ? Role::tryFrom($roleInput) : null;

        if (! $this->has('status_jabatan')) {
            $this->merge(['status_jabatan' => 'definitif']);
        }

        if ($role === Role::Sekretaris) {
            $this->merge([
                'bidang_id' => Bidang::where('nama_bidang', 'Sekretariat')->value('id'),
                'sub_bagian_id' => null,
            ]);
        } elseif ($role === Role::KepalaSubBagian && ! $this->filled('bidang_id') && is_scalar($this->input('sub_bagian_id'))) {
            $this->merge(['bidang_id' => SubBagian::where('id', $this->input('sub_bagian_id'))->value('bidang_id')]);
        }

        // Input jabatan dari browser selalu diabaikan; nama disusun dari pilihan.
        $this->merge(['jabatan_lengkap' => $role ? JabatanPengguna::buat(
            $role,
            is_string($this->input('status_jabatan')) ? $this->input('status_jabatan') : '',
            is_scalar($this->input('bidang_id')) ? Bidang::where('id', $this->input('bidang_id'))->value('nama_bidang') : null,
            is_scalar($this->input('sub_bagian_id')) ? SubBagian::where('id', $this->input('sub_bagian_id'))->value('nama_sub_bagian') : null,
        ) : null]);
    }

    protected function aturanPenempatan(): array
    {
        $roleInput = $this->input('role');
        $role = is_string($roleInput) ? Role::tryFrom($roleInput) : null;
        $wajibBidang = $role === Role::KepalaBidang || $role === Role::KepalaSubBagian || $role === Role::Sekretaris || $role?->isPelaksana();
        $bidang = Rule::exists('bidangs', 'id');
        if ($role === Role::KepalaBidang) {
            $bidang->whereNot('nama_bidang', 'Sekretariat');
        }

        return [
            'status_jabatan' => ['required', Rule::in($role?->mendukungStatusJabatan() ? ['definitif', 'plt', 'plh'] : ['definitif'])],
            'jabatan_lengkap' => ['nullable', 'string', 'max:150'],
            'bidang_id' => [$wajibBidang ? 'required' : 'nullable', 'integer', $bidang],
            'sub_bagian_id' => [
                $role === Role::KepalaSubBagian ? 'required' : 'nullable',
                'integer',
                Rule::exists('sub_bagians', 'id')->where('bidang_id', $this->input('bidang_id')),
            ],
        ];
    }
}
