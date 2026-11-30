<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Named RequirementNotification to avoid clashing with Laravel's own Notification classes. */
class RequirementNotification extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'notifications';
    protected $primaryKey = 'notification_id';
    protected $fillable = ['affected_id', 'message', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function affectedUser(): BelongsTo
    {
        return $this->belongsTo(AffectedUser::class, 'affected_id', 'affected_id');
    }
}
