<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    use HasFactory;
    protected $guarded = [];


    public function produits()
    {
        return $this->belongsToMany(Produit::class, 'produitpromotions');
    }

    // Scopes
//    public function scopeActive($query)
//    {
//        return $query->where('date_debut', '<=', now())
//            ->where('date_fin', '>=', now());
//    }
//
//    public function scopeExpired($query)
//    {
//        return $query->where('date_fin', '<', now());
//    }
//
//    public function scopeFuture($query)
//    {
//        return $query->where('date_debut', '>', now());
//    }

    // Méthodes utilitaires
    public function isActive()
    {
        return now()->between($this->date_debut, $this->date_fin);
    }

    public function isExpired()
    {
        return now() > $this->date_fin;
    }

    public function isFuture()
    {
        return now() < $this->date_debut;
    }

//    public function getDureeAttribute()
//    {
//        return $this->date_debut->diffInDays($this->date_fin);
//    }
}
