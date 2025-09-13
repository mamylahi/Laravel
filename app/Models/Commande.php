<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    use HasFactory;
    protected $guarded = [];

    protected $casts = [
        'total' => 'decimal:2',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function commandeProduits()
    {
        return $this->hasMany(CommandeProduit::class);
    }

    public function produits()
    {
        return $this->belongsToMany(Produit::class, 'commande_produits')
            ->withPivot(['quantite', 'prix_unitaire'])
            ->withTimestamps();
    }

    public function livraison()
    {
        return $this->hasOne(Livraison::class);
    }

    public function facture()
    {
        return $this->hasOne(Facture::class);
    }

    // Méthodes utilitaires pour les statuts
    public function isEnPreparation()
    {
        return $this->statut === 'EN_PREPARATION';
    }

    public function isPrete()
    {
        return $this->statut === 'PRETE';
    }

    public function isEnLivraison()
    {
        return $this->statut === 'EN_LIVRAISON';
    }

    public function isLivree()
    {
        return $this->statut === 'LIVREE';
    }

    public function isPayeEnLigne()
    {
        return $this->mode_paiement === 'EN_LIGNE';
    }

    public function isPayeLivraison()
    {
        return $this->mode_paiement === 'LIVRAISON';
    }

}
