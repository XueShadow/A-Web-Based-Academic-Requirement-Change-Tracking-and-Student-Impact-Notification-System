<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AffectedUser extends Model
{
    protected $primaryKey = 'affected_id';
    public $timestamps = false;
    protected $fillable = ['version_id', 'student_id', 'identified_at'];

    protected function casts(): array
    {
        return ['identified_at' => 'datetime'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(RequirementVersion::class, 'version_id', 'version_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id', 'user_id');
    }

    public function notification(): HasOne
    {
        return $this->hasOne(RequirementNotification::class, 'affected_id', 'affected_id');
    }

    public function acknowledgment(): HasOne
    {
        return $this->hasOne(Acknowledgment::class, 'affected_id', 'affected_id');
    }
}
