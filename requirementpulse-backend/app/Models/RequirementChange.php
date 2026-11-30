<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class RequirementChange extends Model
{
    use Immutable;

    protected $primaryKey = 'change_id';
    public $timestamps = false;
    protected $fillable = ['version_id', 'prev_version_id', 'field_name', 'old_value', 'new_value'];
}
