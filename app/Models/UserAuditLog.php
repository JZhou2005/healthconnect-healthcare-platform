<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class UserAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper method to create log entries cleanly.
     *
     * Usage:
     * UserAuditLog::log('QUEUE_CALL_NEXT', 'Called ticket #1002');
     */
    public static function log(string $action, string $description, ?int $userId = null, ?string $ipAddress = null): self
    {
        return static::create([
            'user_id'     => $userId ?? Auth::id(),
            'action'      => strtoupper($action),
            'description' => $description,
            'ip_address'  => $ipAddress ?? request()->ip(),
        ]);
    }
}