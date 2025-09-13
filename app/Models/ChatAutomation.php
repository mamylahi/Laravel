<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatAutomation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger',
        'action_type',
        'target_model',
        'action_config',
        'is_active',
        'description'
    ];

    protected $casts = [
        'action_config' => 'array',
        'is_active' => 'boolean'
    ];

    public function matches(string $message): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $message = strtolower($message);
        $triggers = explode('|', strtolower($this->trigger));

        foreach ($triggers as $trigger) {
            if (str_contains($message, trim($trigger))) {
                return true;
            }
        }

        return false;
    }
}
