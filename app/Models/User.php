<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department',
        'is_available',

        // Doctor specific
        'room_number',
        'specialization',
        'max_daily_patients',

        // Patient specific
        'ic_number',
        'phone_number',
        'emergency_contact',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_available' => 'boolean',
        ];
    }

    /**
     * Always return normalized lowercase role when accessing $user->role.
     */
    public function getRoleAttribute($value): string
    {
        return strtolower(trim($value ?? 'patient'));
    }

    /**
     * Always store normalized lowercase role when setting $user->role.
     */
    public function setRoleAttribute($value): void
    {
        $this->attributes['role'] = strtolower(trim($value ?? 'patient'));
    }

    /**
     * Role helper checks for system-wide authorization.
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'administrator']);
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function isPatient(): bool
    {
        return $this->role === 'patient';
    }

    public function isstaff(): bool
    {
        return $this->role === 'staff';
    }

    /**
     * Get the target dashboard route name based on the user's role.
     */
    public function getDashboardRouteName(): string
    {
        return match ($this->role) {
            'doctor'                 => 'doctor.dashboard',
            'administrator', 'admin' => 'admin.dashboard',
            'staff'                  => 'staff.queue.dashboard',
            'patient'                => 'patient.dashboard',
            default                  => 'patient.dashboard',
        };
    }

    public function packageRegistrations(): HasMany
    {
        return $this->hasMany(UserPackage::class, 'patient_id');
    }

    public function healthConnectNotifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class, 'user_id');
    }

    public function wellnessLogs(): HasMany
    {
        return $this->hasMany(PatientWellnessLog::class, 'user_id');
    }

    public function healthTargets(): HasMany
    {
        return $this->hasMany(HealthTarget::class, 'user_id');
    }

    // Patient's appointments
    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }

    // Doctor's assigned appointments
    public function doctorAppointments()
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    // Doctor's weekly schedule
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'doctor_id');
    }

    // Patient's queue tickets
    public function queues()
    {
        return $this->hasMany(Queue::class, 'patient_id');
    }
}