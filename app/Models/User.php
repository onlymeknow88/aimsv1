<?php

namespace App\Models;

use App\Traits\SendsEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasUuids, SoftDeletes, SendsEmail;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'microsoft_id',
        'microsoft_token',
        'avatar',
        'azure_tenant_id',
        'department_id',
        'google2fa_secret',
        'google2fa_enabled',
        'email_otp',
        'email_otp_expires_at',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'google2fa_enabled' => 'boolean',
            'is_active' => 'boolean',
            'email_otp_expires_at' => 'datetime',
        ];
    }


    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function getDepartmentIdAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }
        return $this->employee?->department_id;
    }

    public function documentRoles()
    {
        return $this->belongsToMany(
            AimsRole::class,
            'aims_user_roles',
            'user_id',
            'role_id'
        );
    }

    public function hasDocumentAccess(string $permissionSlug): bool
    {
        return \Cache::remember("user.{$this->id}.doc_perms", 3600, function() {
            return $this->documentRoles()
                ->with('permissions')
                ->get()
                ->pluck('permissions.*.slug')
                ->flatten()
                ->unique()
                ->toArray();
        })->contains($permissionSlug) || $this->role === 'super_admin';
    }

    public function employee()
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    public function isSystemAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'system_admin']);
    }

    /**
     * True bila admin sistem TAPI memegang role modul eksplisit.
     * Artinya akses portal mengikuti role modul (scoped), bukan bypass penuh.
     * Admin tanpa role modul tetap bypass seperti dulu. Backoffice /admin
     * tidak terpengaruh (tetap gate super_admin di AdminMiddleware).
     */
    public function isScopedByModuleRoles(?string $moduleSlug = null): bool
    {
        if (!$this->isSystemAdmin()) {
            return false;
        }

        $cacheKey = $moduleSlug
            ? "user.{$this->id}.has_module_roles.{$moduleSlug}"
            : "user.{$this->id}.has_module_roles";

        return \Cache::remember($cacheKey, 60, function () use ($moduleSlug) {
            if ($moduleSlug) {
                return $this->documentRoles()
                    ->whereHas('module', fn($q) => $q->where('slug', $moduleSlug))
                    ->exists();
            }
            return $this->documentRoles()->exists();
        });
    }

    /**
     * Cek apakah karyawan terkait telah mengundurkan diri (resign_date tidak null).
     * Aturan login: jika resign_date terisi (tidak null), user diblokir dari login.
     */
    public function hasResigned(): bool
    {
        if (!$this->relationLoaded('employee')) {
            $this->load('employee');
        }

        $emp = $this->employee;
        if (!$emp || empty($emp->resign_date)) {
            return false;
        }

        return true;
    }

    /**
     * Dapatkan tanggal resign dalam format d/m/Y.
     */
    public function getResignDateFormatted(): ?string
    {
        if (!$this->relationLoaded('employee')) {
            $this->load('employee');
        }

        $emp = $this->employee;
        if (!$emp || empty($emp->resign_date)) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($emp->resign_date)->format('d/m/Y');
        } catch (\Throwable $e) {
            return (string) $emp->resign_date;
        }
    }

    /**
     * Kirim notifikasi reset password via Azure Email Service (Office365).
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $this->getEmailForPasswordReset(),
        ], false));

        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        try {
            $this->sendEmailWithTemplate(
                'emails.reset-password',
                [
                    'user'     => $this,
                    'resetUrl' => $resetUrl,
                    'expire'   => $expire,
                ],
                $this->getEmailForPasswordReset(),
                'AIMS - Reset Password Notification'
            );
        } catch (\Throwable $e) {
            \Log::error('Template email gagal untuk reset password, fallback simple: ' . $e->getMessage());
            $body = "Halo {$this->name},\n\n" .
                    "Anda menerima email ini karena ada permintaan reset password untuk akun Anda di AIMS.\n\n" .
                    "Silakan klik tautan berikut untuk mereset kata sandi Anda:\n{$resetUrl}\n\n" .
                    "Tautan ini akan kedaluwarsa dalam {$expire} menit.\n\n" .
                    "Jika Anda tidak meminta reset password, abaikan email ini.\n\n" .
                    "Salam,\nAIMS";
            try {
                $this->sendSimpleEmail($this->getEmailForPasswordReset(), 'AIMS - Reset Password Notification', $body);
            } catch (\Throwable $e2) {
                \Log::error('Fallback simple email reset password juga gagal: ' . $e2->getMessage());
            }
        }
    }
}
