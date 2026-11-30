<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Requirement extends Model
{
    public const UPDATED_AT = null;

    protected $primaryKey = 'requirement_id';
    protected $fillable = ['section_id', 'created_by', 'title', 'status'];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id', 'section_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RequirementVersion::class, 'requirement_id', 'requirement_id')->orderBy('version_no');
    }

    /** "Current version = highest version_no" (paper: Database Consistency Check). */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(RequirementVersion::class, 'requirement_id', 'requirement_id')->ofMany('version_no', 'max');
    }

    /**
     * Who may see which requirement (paper: Table 1).
     * Admin/coordinator: all. Instructor: own sections. Student/class rep: published or
     * archived requirements of their own sections, or ones that affected them.
     */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->hasRole(User::ADMIN, User::COORDINATOR)) {
            return $q;
        }
        if ($u->hasRole(User::INSTRUCTOR)) {
            return $q->whereHas('section', fn ($s) => $s->where('instructor_id', $u->user_id));
        }

        return $q->where('status', '!=', 'draft')->where(function ($w) use ($u) {
            $w->whereHas('section.students', fn ($s) => $s->where('users.user_id', $u->user_id))
              ->orWhereHas('versions.affectedUsers', fn ($a) => $a->where('student_id', $u->user_id));
        });
    }

    public function isVisibleTo(User $u): bool
    {
        return static::visibleTo($u)->whereKey($this->getKey())->exists();
    }
}
