<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionProduit extends Model
{
    use HasFactory;
    protected $guarded = [];

    // Relations
    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }
}
