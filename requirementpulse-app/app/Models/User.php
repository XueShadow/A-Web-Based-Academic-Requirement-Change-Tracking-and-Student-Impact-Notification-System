<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    public const STUDENT = 'student';
    public const INSTRUCTOR = 'instructor';
    public const CLASS_REP = 'class_representative';
    public const COORDINATOR = 'coordinator';
    public const ADMIN = 'administrator';
    public const ROLES = [self::STUDENT, self::INSTRUCTOR, self::CLASS_REP, self::COORDINATOR, self::ADMIN];

    protected $primaryKey = 'user_id';
    public $timestamps = false;
    protected $fillable = ['id_number', 'full_name', 'email', 'password_hash', 'role', 'is_active'];
    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['password_hash' => 'hashed', 'is_active' => 'boolean'];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Students and class representatives both receive and acknowledge changes. */
    public function isStudentLike(): bool
    {
        return $this->hasRole(self::STUDENT, self::CLASS_REP);
    }

    public function sectionsTaught(): HasMany
    {
        return $this->hasMany(Section::class, 'instructor_id', 'user_id');
    }

    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'section_members', 'student_id', 'section_id', 'user_id', 'section_id');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members', 'student_id', 'group_id', 'user_id', 'group_id');
    }
}
