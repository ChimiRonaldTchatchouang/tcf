<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sounds_enabled' => 'boolean', 'haptics_enabled' => 'boolean', 'audio_speed' => 'float',
            'email_daily' => 'boolean', 'email_reminders' => 'boolean', 'email_news' => 'boolean',
        ];
    }
}
