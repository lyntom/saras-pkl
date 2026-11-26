<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Enums\StatusUser;
use App\Support\NomorWhatsapp;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'nip',
        'no_whatsapp',
        'foto_profil',
        'role',
        'status_jabatan',
        'jabatan_lengkap',
        'bidang_id',
        'sub_bagian_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = ['wajib_ganti_sandi' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => StatusUser::class,
            'wajib_ganti_sandi' => 'boolean',
        ];
    }

    // ----------------------------------------------------------------
    // Mutator — normalisasi data sebelum disimpan
    // ----------------------------------------------------------------

    /**
     * Normalisasi nomor WhatsApp ke format 62xxxxxxxxxx saat di-set.
     * Jaring pengaman: meskipun FormRequest sudah menormalisasi, mutator ini
     * memastikan konsistensi bila nomor di-set langsung via Model::create/update.
     */
    protected function noWhatsapp(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => NomorWhatsapp::normalisasi($value),
        );
    }

    /**
     * Username disimpan dalam huruf kecil.
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    // ----------------------------------------------------------------
    // View prefix — satu titik terpusat untuk memilih folder view
    // ----------------------------------------------------------------

    /** Folder view tetap memakai tampilan lama untuk setiap role. */
    private const VIEW_BASE = [
        'admin' => 'admin',
        'arsiparis' => 'arsiparis',
        'kepala_dinas' => 'kadis',
        'sekretaris' => 'sekre',
        'kepala_bidang' => 'kabid',
        'kepala_sub_bagian' => 'kasubbag',
        'jafung' => 'staf',
        'staf' => 'staf',
    ];

    public function viewPrefix(): string
    {
        $base = self::VIEW_BASE[$this->role->value];

        if ($this->role->mendukungStatusJabatan() && in_array($this->status_jabatan, ['plt', 'plh'], true)) {
            $variant = "{$this->status_jabatan}-{$base}";

            return view()->exists("{$variant}.dashboard") ? $variant : $base;
        }

        return $base;
    }

    /** Kadis membuat disposisi awal; penerusan node dimulai dari Sekretaris. */
    public function bisaMeneruskan(): bool
    {
        return $this->role !== Role::KepalaDinas && $this->role->bisaMeneruskan();
    }

    /** Bawahan aktif pada jenjang langsung, berdasarkan rantai di enum Role. */
    public function scopeBawahanDisposisi($query, ?User $atasan)
    {
        return $query->where('status', StatusUser::Aktif->value)
            ->whereIn('role', array_column($atasan?->role->teruskanKe() ?? [], 'value'));
    }

    // ----------------------------------------------------------------
    // Helper cek role
    // ----------------------------------------------------------------

    /** Dipakai di Gate/Policy dan Blade agar terbaca ekspresif. */
    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Apakah user ini punya jejak arsip yang mengunci penghapusan?
     */
    public function punyaJejakArsip(): bool
    {
        return $this->suratMasukDicatat()->exists()
            || $this->suratKeluarDibuat()->exists()
            || $this->disposisiDikirim()->exists()
            || $this->disposisiDiterima()->exists()
            || $this->undanganPesertas()->exists();
    }

    // ---------- Relasi organisasi ----------

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function subBagian(): BelongsTo
    {
        return $this->belongsTo(SubBagian::class);
    }

    // ---------- Relasi persuratan ----------

    /** Surat masuk yang dicatat oleh user ini (sebagai Arsiparis). */
    public function suratMasukDicatat(): HasMany
    {
        return $this->hasMany(SuratMasuk::class, 'dicatat_oleh');
    }

    /** Surat keluar yang dibuat oleh user ini. */
    public function suratKeluarDibuat(): HasMany
    {
        return $this->hasMany(SuratKeluar::class, 'dibuat_oleh');
    }

    // ---------- Relasi disposisi ----------

    /** Disposisi yang dikirim user ini. */
    public function disposisiDikirim(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'dari_user_id');
    }

    /** Disposisi yang diterima user ini. */
    public function disposisiDiterima(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'kepada_user_id');
    }

    /** Baris kepesertaan undangan milik user ini. */
    public function undanganPesertas(): HasMany
    {
        return $this->hasMany(UndanganPeserta::class);
    }

    /** Riwayat notifikasi WhatsApp yang ditujukan ke user ini. */
    public function waLogs(): HasMany
    {
        return $this->hasMany(WaLog::class);
    }
}
