<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acknowledgment extends Model
{
    protected $primaryKey = 'ack_id';
    public $timestamps = false;
    protected $fillable = ['affected_id', 'acknowledged_at'];

    protected function casts(): array
    {
        return ['acknowledged_at' => 'datetime'];
    }
}
