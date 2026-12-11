<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EeSubmission extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['feedback_json' => 'array'];
    }
}
