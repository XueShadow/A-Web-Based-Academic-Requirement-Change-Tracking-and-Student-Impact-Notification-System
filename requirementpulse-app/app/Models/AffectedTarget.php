<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffectedTarget extends Model
{
    protected $primaryKey = 'target_id';

    public $timestamps = false;

    protected $fillable = ['version_id', 'section_id', 'group_id', 'student_id'];
}
