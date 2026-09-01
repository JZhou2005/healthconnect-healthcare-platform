<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
     * Get the target dashboard route name based on the user's role.
     */
    public function getDashboardRouteName(): string
{
    return match ($this->role) {
        'doctor' => 'doctor.dashboard',
        'staff'  => 'staff.queue.dashboard',
        default  => 'patient.dashboard',
    };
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