<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'unit_id', 'unit_ids', 'student_id', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    public const DEFAULT_STUDENT_PASSWORD = 'sarpras123$';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'unit_ids' => 'array',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Mahasiswa master data linked to this account.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Damage reports submitted by this user.
     *
     * @return HasMany<MaintenanceReport, $this>
     */
    public function reportedMaintenanceReports(): HasMany
    {
        return $this->hasMany(MaintenanceReport::class, 'reported_by')->latest('id');
    }

    /**
     * Damage reports assigned to this user.
     *
     * @return HasMany<MaintenanceReport, $this>
     */
    public function assignedMaintenanceReports(): HasMany
    {
        return $this->hasMany(MaintenanceReport::class, 'assigned_to')->latest('id');
    }

    /**
     * Maintenance schedules this user is responsible for.
     *
     * @return HasMany<MaintenanceSchedule, $this>
     */
    public function assignedMaintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class, 'assigned_to')->orderBy('next_due_at');
    }

    /**
     * Unit this user belongs to.
     *
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * All unit IDs this user is assigned to, falling back to the legacy single unit_id.
     *
     * @return list<int>
     */
    public function unitIds(): array
    {
        $ids = filled($this->unit_ids) ? (array) $this->unit_ids : array_filter([$this->unit_id]);

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Whether this account is restricted to assets of its own unit.
     */
    public function isUnitScoped(): bool
    {
        return ! $this->hasRole(['super-admin', 'admin'])
            && $this->hasRole(['kaprodi', 'pegawai']);
    }

    /**
     * Audit/activity logs for this user.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('id');
    }
}
