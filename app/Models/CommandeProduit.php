<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommandeProduit extends Model
{
    use HasFactory;
    protected  $guarded = [];

    protected $casts = [
        'quantite' => 'integer',
        'prix_unitaire' => 'decimal:2',
    ];

    // Relations
    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    // Méthodes utilitaires
//    public function getSousTotal()
//    {
//        return $this->quantite * $this->prix_unitaire;
//    }
//
//    // Accessor pour le sous-total
//    public function getSousTotalAttribute()
//    {
//        return $this->getSousTotal();
//    }
}
