<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $primaryKey = 'section_id';
    public $timestamps = false;
    protected $fillable = ['instructor_id', 'section_code', 'subject_title', 'term'];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id', 'user_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'section_members', 'section_id', 'student_id', 'section_id', 'user_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class, 'section_id', 'section_id');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(Requirement::class, 'section_id', 'section_id');
    }
}
