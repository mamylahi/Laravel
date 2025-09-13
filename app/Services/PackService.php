<?php

namespace App\Services;

use App\Models\Pack;
use App\Models\Produit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PackService
{
    /**
     * Récupérer tous les packs avec leurs produits
     */
    public function index()
    {
        $packs = Pack::with(['produits'])->get();

        // Transformer les chemins d'images pour qu'ils soient accessibles
        $packs->transform(function ($pack) {
            if ($pack->image) {
                $pack->image = $this->getImageUrl($pack->image);
            }

            // Transformer aussi les images des produits si nécessaire
            if ($pack->produits) {
                $pack->produits->transform(function ($produit) {
                    if ($produit->image) {
                        $produit->image = $this->getImageUrl($produit->image);
                    }
                    return $produit;
                });
            }

            return $pack;
        });

        return $packs;
    }

    /**
     * Créer un nouveau pack
     */
    public function store(array $request)
    {
        return DB::transaction(function () use ($request) {
            Log::info('Données reçues dans PackService::store:', $request);

            // Extraire et traiter les produits des données de la requête
            $produits = $this->extractProduits($request);
            unset($request['produits']);

            // Valider que tous les champs requis sont présents
            if (!isset($request['nom']) || !isset($request['prix']) || !isset($request['prix_original'])) {
                throw new \Exception('Champs obligatoires manquants');
            }

            // Traiter l'image si elle est fournie comme fichier
            if (isset($request['image']) && is_file($request['image'])) {
                $imagePath = $this->uploadImage($request['image']);
                $request['image'] = $imagePath;
            }

            // Créer le pack
            $pack = Pack::create($request);
            Log::info('Pack créé avec l\'ID: ' . $pack->id);

            // Attacher les produits au pack avec leurs quantités
            if (!empty($produits)) {
                $this->attachProduitsTopack($pack, $produits);
            }

            // Charger les relations et transformer l'image pour le retour
            $pack->load(['produits']);
            if ($pack->image) {
                $pack->image = $this->getImageUrl($pack->image);
            }

            return $pack;
        });
    }

    /**
     * Récupérer un pack spécifique
     */
    public function show(string $id)
    {
        $pack = Pack::with(['produits'])->find($id);

        if ($pack) {
            // Transformer l'image du pack
            if ($pack->image) {
                $pack->image = $this->getImageUrl($pack->image);
            }

            // Transformer les images des produits
            if ($pack->produits) {
                $pack->produits->transform(function ($produit) {
                    if ($produit->image) {
                        $produit->image = $this->getImageUrl($produit->image);
                    }
                    return $produit;
                });
            }
        }

        return $pack;
    }

    /**
     * Mettre à jour un pack
     */
    public function update(array $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $pack = Pack::findOrFail($id);

            Log::info('Mise à jour du pack ' . $id . ' avec:', $request);

            // Si des produits sont fournis dans la mise à jour
            if (isset($request['produits'])) {
                $produits = $this->extractProduits($request);
                unset($request['produits']);

                // Synchroniser les produits (remplace toutes les relations existantes)
                $this->syncProduitsTopack($pack, $produits);
            }

            // Gérer l'upload de la nouvelle image
            if (isset($request['image']) && is_file($request['image'])) {
                // Supprimer l'ancienne image
                if ($pack->image) {
                    $this->deleteOldImage($pack->image);
                }

                // Uploader la nouvelle image
                $imagePath = $this->uploadImage($request['image']);
                $request['image'] = $imagePath;
            }

            // Mettre à jour les autres champs du pack
            $pack->update($request);

            // Recharger avec les relations et transformer l'image
            $pack->load(['produits']);
            if ($pack->image) {
                $pack->image = $this->getImageUrl($pack->image);
            }

            return $pack;
        });
    }

    /**
     * Supprimer un pack
     */
    public function destroy(string $id)
    {
        return DB::transaction(function () use ($id) {
            $pack = Pack::findOrFail($id);

            // Supprimer l'image associée
            if ($pack->image) {
                $this->deleteOldImage($pack->image);
            }

            // Les relations seront supprimées automatiquement grâce à onDelete('cascade')
            $pack->delete();

            return true;
        });
    }

    /**
     * Upload une image et retourne le chemin de stockage
     */
    private function uploadImage($imageFile): string
    {
        try {
            // Générer un nom unique pour l'image
            $imageName = time() . '_' . uniqid() . '.' . $imageFile->getClientOriginalExtension();

            // Stocker l'image dans storage/app/public/packs
            $imagePath = $imageFile->storeAs('packs', $imageName, 'public');

            // Retourner le chemin relatif
            return $imagePath;
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'upload de l\'image: ' . $e->getMessage());
            throw new \Exception('Erreur lors de l\'upload de l\'image');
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

    /**
     * Extraire les produits des données de requête
     */
    private function extractProduits(array &$request): array
    {
        $produits = [];

        // Si les produits sont dans le champ 'produits' (JSON décodé)
        if (isset($request['produits']) && is_array($request['produits'])) {
            $produits = $request['produits'];
        }
        // Si les produits sont dans le format FormData
        else {
            foreach ($request as $key => $value) {
                if (preg_match('/^produits_(\d+)_(id|quantite)$/', $key, $matches)) {
                    $index = $matches[1];
                    $field = $matches[2];
                    $produits[$index][$field] = $value;
                }
            }

            // Réorganiser en tableau indexé
            if (!empty($produits)) {
                $produits = array_values($produits);
            }
        }

        Log::info('Produits extraits:', $produits);
        return $produits;
    }

    /**
     * Supprimer une ancienne image
     */
    private function deleteOldImage(string $imagePath)
    {
        try {
            // Nettoyer le chemin pour obtenir juste le chemin relatif
            $cleanPath = str_replace('/storage/', '', $imagePath);
            $cleanPath = str_replace(url('/storage/'), '', $cleanPath);
            $cleanPath = str_replace(url('/'), '', $cleanPath);

            if (Storage::disk('public')->exists($cleanPath)) {
                Storage::disk('public')->delete($cleanPath);
                Log::info('Ancienne image supprimée: ' . $cleanPath);
            }
        } catch (\Exception $e) {
            Log::warning('Erreur lors de la suppression de l\'image: ' . $e->getMessage());
        }
    }

    /**
     * Attacher des produits à un pack avec quantités (pour création)
     */
    private function attachProduitsTopack(Pack $pack, array $produits)
    {
        try {
            if (empty($produits)) {
                return;
            }

            // Préparer les données pour l'attachement
            $syncData = [];
            foreach ($produits as $produit) {
                if (isset($produit['id']) && isset($produit['quantite'])) {
                    // Vérifier que le produit existe
                    if (Produit::find($produit['id'])) {
                        $syncData[$produit['id']] = ['quantite' => (int)$produit['quantite']];
                    }
                }
            }

            if (!empty($syncData)) {
                $pack->produits()->attach($syncData);
                Log::info('Produits attachés au pack:', $syncData);
            }

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'attachement des produits au pack: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Synchroniser les produits d'un pack avec quantités (pour mise à jour)
     */
    private function syncProduitsTopack(Pack $pack, array $produits)
    {
        try {
            // Préparer les données pour la synchronisation
            $syncData = [];
            foreach ($produits as $produit) {
                if (isset($produit['id']) && isset($produit['quantite'])) {
                    // Vérifier que le produit existe
                    if (Produit::find($produit['id'])) {
                        $syncData[$produit['id']] = ['quantite' => (int)$produit['quantite']];
                    }
                }
            }

            // Utiliser sync pour remplacer toutes les relations
            $pack->produits()->sync($syncData);
            Log::info('Produits synchronisés pour le pack:', $syncData);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la synchronisation des produits du pack: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Ajouter un produit à un pack existant
     */
    public function ajouterProduit(string $packId, int $produitId, int $quantite = 1)
    {
        return DB::transaction(function () use ($packId, $produitId, $quantite) {
            $pack = Pack::findOrFail($packId);
            $produit = Produit::findOrFail($produitId);

            // Vérifier si le produit est déjà dans le pack
            if ($pack->produits()->where('produit_id', $produitId)->exists()) {
                throw new \Exception('Ce produit est déjà présent dans le pack');
            }

            $pack->produits()->attach($produitId, ['quantite' => $quantite]);

            return $pack->load('produits');
        });
    }

    /**
     * Retirer un produit d'un pack
     */
    public function retirerProduit(string $packId, int $produitId)
    {
        return DB::transaction(function () use ($packId, $produitId) {
            $pack = Pack::findOrFail($packId);
            $pack->produits()->detach($produitId);

            return $pack->load('produits');
        });
    }

    /**
     * Mettre à jour la quantité d'un produit dans un pack
     */
    public function updateQuantiteProduit(string $packId, int $produitId, int $quantite)
    {
        return DB::transaction(function () use ($packId, $produitId, $quantite) {
            $pack = Pack::findOrFail($packId);

            if ($pack->produits()->where('produit_id', $produitId)->exists()) {
                $pack->produits()->updateExistingPivot($produitId, ['quantite' => $quantite]);
            } else {
                throw new \Exception('Ce produit n\'est pas présent dans le pack');
            }

            return $pack->load('produits');
        });
    }

    /**
     * Obtenir les statistiques d'un pack
     */
    public function getPackStats(string $packId = null)
    {
        if ($packId) {
            $pack = Pack::with('produits')->findOrFail($packId);

            return [
                'pack' => $pack,
                'nombre_produits' => $pack->produits->count(),
                'quantite_totale' => $pack->produits->sum('pivot.quantite'),
                'prix_total_produits' => $pack->prix_total_produits ?? 0,
                'economie' => $pack->economie ?? 0,
                'pourcentage_reduction' => $pack->pourcentage_reduction ?? 0
            ];
        } else {
            // Statistiques globales
            $packs = Pack::with('produits')->get();
            $packsAvecReduction = $packs->filter(function($pack) {
                return ($pack->prix_original - $pack->prix) > 0;
            });

            return [
                'total' => $packs->count(),
                'avecReduction' => $packsAvecReduction->count(),
                'sansReduction' => $packs->count() - $packsAvecReduction->count(),
                'prixMoyen' => $packs->avg('prix') ?? 0,
                'prixOriginalMoyen' => $packs->avg('prix_original') ?? 0,
                'economieTotal' => $packsAvecReduction->sum(function($pack) {
                    return $pack->prix_original - $pack->prix;
                }),
                'reductionMoyenne' => $packsAvecReduction->avg(function($pack) {
                        return $pack->prix_original > 0 ? (($pack->prix_original - $pack->prix) / $pack->prix_original) * 100 : 0;
                    }) ?? 0
            ];
        }
    }
}
