<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function commandeProduits()
    {
        return $this->hasMany(CommandeProduit::class);
    }

    public function commandes()
    {
        return $this->belongsToMany(Commande::class, 'commande_produits')
            ->withPivot(['quantite', 'prix_unitaire'])
            ->withTimestamps();
    }

    public function promotions()
    {
        return $this->belongsToMany(Promotion::class, 'produitpromotions');
    }

    public function packs()
    {
        return $this->belongsToMany(Pack::class, 'packproduits');
    }

    // Méthodes utilitaires
    public function isEnStock()
    {
        return $this->stock > 0;
    }

//    public function getPrixAvecPromotionAttribute()
//    {
//        $promotion = $this->promotions()
//            ->where('date_debut', '<=', now())
//            ->where('date_fin', '>=', now())
//            ->first();
//
//        if ($promotion) {
//            return $this->prix * (1 - $promotion->reduction / 100);
//        }
//
//        return $this->prix;
//    }

}
