<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'user_role', 'action', 'module', 'target_type', 'target_id', 'old_value', 'new_value', 'ip_address', 'user_agent', 'prev_hash', 'entry_hash'];

    protected $casts = ['old_value' => 'array', 'new_value' => 'array'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
