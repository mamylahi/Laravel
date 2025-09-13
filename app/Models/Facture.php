<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Facture extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }
//
//    // Méthodes utilitaires
//    public function getUrlPdf()
//    {
//        return Storage::url($this->chemin_pdf);
//    }
//
//    public function existePdf()
//    {
//        return Storage::exists($this->chemin_pdf);
//    }
//
//    public function supprimerPdf()
//    {
//        if ($this->existePdf()) {
//            Storage::delete($this->chemin_pdf);
//        }
//    }
//
//    // Accessor pour l'URL du PDF
//    public function getUrlAttribute()
//    {
//        return $this->getUrlPdf();
//    }
//
//    // Accessor pour le nom du fichier
//    public function getNomFichierAttribute()
//    {
//        return basename($this->chemin_pdf);
//    }
}
