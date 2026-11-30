<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequirementVersion extends Model
{
    use Immutable;

    public const UPDATED_AT = null;

    protected $primaryKey = 'version_id';
    protected $fillable = [
        'requirement_id', 'edited_by', 'version_no', 'description', 'instructions', 'deadline',
        'submission_format', 'submission_method', 'change_reason',
    ];

    protected function casts(): array
    {
        return ['deadline' => 'datetime', 'version_no' => 'integer'];
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Requirement::class, 'requirement_id', 'requirement_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by', 'user_id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(RequirementChange::class, 'version_id', 'version_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(AffectedTarget::class, 'version_id', 'version_id');
    }

    public function affectedUsers(): HasMany
    {
        return $this->hasMany(AffectedUser::class, 'version_id', 'version_id');
    }
}
