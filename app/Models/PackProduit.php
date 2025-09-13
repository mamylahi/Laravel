<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackProduit extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function pack()
    {
        return $this->belongsTo(Pack::class);
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }
}
