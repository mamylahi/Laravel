<?php

namespace App\Services;

use App\Models\Promotion;
use App\Models\ProduitPromotion;
use App\Models\Produit;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    public function index()
    {
        $promotion = Promotion::with(['produits'])->get();
        return $promotion;
    }

    public function store(array $request)
    {
        return DB::transaction(function () use ($request) {
            // Extraire les produits des données de la requête
            $produitIds = $request['produits'] ?? [];
            unset($request['produits']);

            // Créer la promotion
            $promotion = Promotion::create($request);

            // Attacher les produits à la promotion
            if (!empty($produitIds)) {
                $this->attachProduitsToPromotion($promotion->id, $produitIds);
            }

            // Charger les relations pour le retour
            return $promotion->load(['produits']);
        });
    }

    public function show(string $id)
    {
        return Promotion::with(['produits'])->find($id);
    }

    public function update(array $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $promotion = Promotion::findOrFail($id);

            // Si des produits sont fournis dans la mise à jour
            if (isset($request['produits'])) {
                $produitIds = $request['produits'];
                unset($request['produits']);

                // Supprimer les anciennes associations
                ProduitPromotion::where('promotion_id', $promotion->id)->delete();

                // Créer les nouvelles associations
                if (!empty($produitIds)) {
                    $this->attachProduitsToPromotion($promotion->id, $produitIds);
                }
            }

            $promotion->update($request);
            return $promotion->load(['produits']);
        });
    }

    public function destroy(int $id)
    {
        return DB::transaction(function () use ($id) {
            $promotion = Promotion::findOrFail($id);

            // Supprimer les associations produit-promotion
            ProduitPromotion::where('promotion_id', $id)->delete();

            // Supprimer la promotion
            $promotion->delete();
        });
    }

    // Méthodes utilitaires

    /**
     * Attacher des produits à une promotion
     */
    private function attachProduitsToPromotion(int $promotionId, array $produitIds)
    {
        foreach ($produitIds as $produitId) {
            // Vérifier que le produit existe
            if (Produit::find($produitId)) {
                ProduitPromotion::create([
                    'promotion_id' => $promotionId,
                    'produit_id' => $produitId,
                ]);
            }
        }
    }

    /**
     * Ajouter un produit à une promotion existante
     */
    public function ajouterProduit(int $promotionId, int $produitId)
    {
        $promotion = Promotion::findOrFail($promotionId);
        $produit = Produit::findOrFail($produitId);

        // Vérifier si l'association existe déjà
        $existe = ProduitPromotion::where('promotion_id', $promotionId)
            ->where('produit_id', $produitId)
            ->exists();

        if (!$existe) {
            ProduitPromotion::create([
                'promotion_id' => $promotionId,
                'produit_id' => $produitId,
            ]);
        }

        return $promotion->load(['produits']);
    }

    /**
     * Retirer un produit d'une promotion
     */
    public function retirerProduit(int $promotionId, int $produitId)
    {
        ProduitPromotion::where('promotion_id', $promotionId)
            ->where('produit_id', $produitId)
            ->delete();

        return Promotion::with(['produits'])->findOrFail($promotionId);
    }

    /**
     * Obtenir les promotions actives
     */
    public function getPromotionsActives()
    {
        return Promotion::with(['produits'])
            ->active()
            ->get();
    }

    /**
     * Obtenir les promotions expirées
     */
    public function getPromotionsExpirees()
    {
        return Promotion::with(['produits'])
            ->expired()
            ->get();
    }

    /**
     * Obtenir les promotions futures
     */
    public function getPromotionsFutures()
    {
        return Promotion::with(['produits'])
            ->future()
            ->get();
    }

    /**
     * Appliquer une promotion à tous les produits d'une catégorie
     */
    public function appliquerACategorie(int $promotionId, int $categorieId)
    {
        return DB::transaction(function () use ($promotionId, $categorieId) {
            $promotion = Promotion::findOrFail($promotionId);

            // Récupérer tous les produits de la catégorie
            $produits = Produit::where('categorie_id', $categorieId)->get();

            foreach ($produits as $produit) {
                // Vérifier si l'association existe déjà
                $existe = ProduitPromotion::where('promotion_id', $promotionId)
                    ->where('produit_id', $produit->id)
                    ->exists();

                if (!$existe) {
                    ProduitPromotion::create([
                        'promotion_id' => $promotionId,
                        'produit_id' => $produit->id,
                    ]);
                }
            }

            return $promotion->load(['produits']);
        });
    }

    /**
     * Obtenir les produits non associés à une promotion
     */
    public function getProduitsNonAssocies(int $promotionId)
    {
        $produitsAssocies = ProduitPromotion::where('promotion_id', $promotionId)
            ->pluck('produit_id');

        return Produit::whereNotIn('id', $produitsAssocies)->get();
    }

    /**
     * Dupliquer une promotion avec ses produits
     */
    public function dupliquer(int $promotionId, array $nouvellesDonnees = [])
    {
        return DB::transaction(function () use ($promotionId, $nouvellesDonnees) {
            $anciennePromotion = Promotion::with(['produits'])->findOrFail($promotionId);

            // Créer la nouvelle promotion
            $donneesPromotion = array_merge([
                'nom' => $anciennePromotion->nom . ' (Copie)',
                'description' => $anciennePromotion->description,
                'reduction' => $anciennePromotion->reduction,
                'date_debut' => now(),
                'date_fin' => now()->addDays(30),
            ], $nouvellesDonnees);

            $nouvellePromotion = Promotion::create($donneesPromotion);

            // Copier les associations produits
            $produitIds = $anciennePromotion->produits->pluck('id')->toArray();
            if (!empty($produitIds)) {
                $this->attachProduitsToPromotion($nouvellePromotion->id, $produitIds);
            }

            return $nouvellePromotion->load(['produits']);
        });
    }
}
