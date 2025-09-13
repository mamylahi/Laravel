<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Livraison extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    // Méthodes utilitaires pour les statuts
    public function isEnRoute()
    {
        return $this->statut === 'EN_ROUTE';
    }

    public function isLivree()
    {
        return $this->statut === 'LIVREE';
    }

//    // Accessor pour l'adresse complète
//    public function getAdresseCompleteAttribute()
//    {
//        return $this->adresse . ', ' . $this->ville;
//    }
}
