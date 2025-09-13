<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
//    public function scopeFromAdmin($query)
//    {
//        return $query->where('is_admin', true);
//    }
//
//    public function scopeFromUser($query)
//    {
//        return $query->where('is_admin', false);
//    }
//
//    public function scopeForUser($query, $userId)
//    {
//        return $query->where('user_id', $userId);
//    }

    // Méthodes utilitaires
    public function isFromAdmin()
    {
        return $this->is_admin;
    }

    public function isFromUser()
    {
        return !$this->is_admin;
    }
}
