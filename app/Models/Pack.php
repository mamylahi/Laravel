<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pack extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'description',
        'prix',
        'prix_original',
        'image'
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'prix_original' => 'decimal:2',
    ];

    /**
     * Relation many-to-many avec les produits
     */
    public function produits()
    {
        return $this->belongsToMany(Produit::class, 'packproduits', 'pack_id', 'produit_id')
            ->withPivot('quantite')
            ->withTimestamps();
    }

    /**
     * Accesseurs pour les calculs
     */
    public function getReductionAttribute()
    {
        return $this->prix_original - $this->prix;
    }

    public function getPourcentageReductionAttribute()
    {
        if ($this->prix_original == 0) return 0;
        return round((($this->prix_original - $this->prix) / $this->prix_original) * 100, 2);
    }

    public function getPrixTotalProduitsAttribute()
    {
        return $this->produits->sum(function ($produit) {
            return $produit->prix * $produit->pivot->quantite;
        });
    }

    public function getEconomieAttribute()
    {
        return $this->prix_total_produits - $this->prix;
    }

    /**
     * Scopes
     */
    public function scopeAvecReduction($query)
    {
        return $query->whereRaw('prix_original > prix');
    }

    public function scopeSansReduction($query)
    {
        return $query->whereRaw('prix_original = prix');
    }
}
