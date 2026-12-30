<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NclcEstimate extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['computed_at' => 'datetime'];
    }
}
