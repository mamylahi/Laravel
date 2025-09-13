<?php

namespace App\Services;

use App\Models\Produit;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProduitService
{
    public function index()
    {
        // Récupérer tous les produits avec leurs catégories
        $produits = Produit::with(['categorie'])->get();

        // Transformer les chemins d'images pour qu'ils soient accessibles
        $produits->transform(function ($produit) {
            if ($produit->image) {
                $produit->image = $this->getImageUrl($produit->image);
            }
            return $produit;
        });

        return $produits;
    }

    public function store(array $request)
    {
        try {
            // Gérer l'upload de l'image
            if (isset($request['image']) && is_file($request['image'])) {
                $imagePath = $this->uploadImage($request['image']);
                $request['image'] = $imagePath;
            }

            $produit = Produit::create($request);

            // Charger la relation et transformer l'image
            $produit->load('categorie');
            if ($produit->image) {
                $produit->image = $this->getImageUrl($produit->image);
            }

            return $produit;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du produit: ' . $e->getMessage());
            throw $e;
        }
    }

    public function show(string $id)
    {
        $produit = Produit::with(['categorie'])->find($id);

        if ($produit && $produit->image) {
            $produit->image = $this->getImageUrl($produit->image);
        }

        return $produit;
    }

    public function update(array $request, string $id)
    {
        try {
            $produit = Produit::findOrFail($id);

            // Gérer l'upload de la nouvelle image
            if (isset($request['image']) && is_file($request['image'])) {
                // Supprimer l'ancienne image
                if ($produit->image) {
                    $this->deleteImage($produit->image);
                }

                // Uploader la nouvelle image
                $imagePath = $this->uploadImage($request['image']);
                $request['image'] = $imagePath;
            }

            $produit->update($request);

            // Recharger avec la relation et transformer l'image
            $produit->load('categorie');
            if ($produit->image) {
                $produit->image = $this->getImageUrl($produit->image);
            }

            return $produit;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du produit: ' . $e->getMessage());
            throw $e;
        }
    }

    public function destroy(int $id)
    {
        try {
            $produit = Produit::find($id);

            if ($produit) {
                // Supprimer l'image associée
                if ($produit->image) {
                    $this->deleteImage($produit->image);
                }

                $produit->delete();
                return true;
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du produit: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Upload une image et retourne le chemin de stockage
     */
    private function uploadImage($imageFile): string
    {
        try {
            // Générer un nom unique pour l'image
            $imageName = time() . '_' . uniqid() . '.' . $imageFile->getClientOriginalExtension();

            // Stocker l'image dans storage/app/public/produits
            $imagePath = $imageFile->storeAs('produits', $imageName, 'public');

            // Retourner le chemin relatif
            return $imagePath;
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'upload de l\'image: ' . $e->getMessage());
            throw new \Exception('Erreur lors de l\'upload de l\'image');
        }
    }

    /**
     * Supprimer une image du stockage
     */
    private function deleteImage(string $imagePath): bool
    {
        try {
            // Nettoyer le chemin pour obtenir juste le nom du fichier
            $cleanPath = str_replace('/storage/', '', $imagePath);
            $cleanPath = str_replace(url('/storage/'), '', $cleanPath);

            if (Storage::disk('public')->exists($cleanPath)) {
                return Storage::disk('public')->delete($cleanPath);
            }

            return true;
        } catch (\Exception $e) {
            Log::warning('Erreur lors de la suppression de l\'image: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtenir l'URL complète de l'image
     */
    private function getImageUrl(string $imagePath): string
    {
        // Si c'est déjà une URL complète, la retourner
        if (str_starts_with($imagePath, 'http')) {
            return $imagePath;
        }

        // Si le chemin commence par /storage/, construire l'URL complète
        if (str_starts_with($imagePath, '/storage/')) {
            return url($imagePath);
        }

        // Sinon, construire l'URL depuis le chemin de stockage
        return url('/storage/' . $imagePath);
    }
}
