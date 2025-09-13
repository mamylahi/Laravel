<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\CommandeProduit;
use App\Models\Produit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommandeService
{
    public function index()
    {
        $commande = Commande::with(['user', 'produits', 'livraison'])->get();
        return $commande;
    }

    public function store(array $request)
    {
        Log::info('CommandeService::store - Début', ['request' => $request]);

        return DB::transaction(function () use ($request) {
            // Extraire les produits des données de la requête
            $produits = $request['produits'] ?? [];
            unset($request['produits']);

            Log::info('Produits à traiter:', ['produits' => $produits]);

            // Calculer le total de la commande
            $total = 0;
            $produitsData = [];

            foreach ($produits as $produitData) {
                $produit = Produit::findOrFail($produitData['produit_id']);
                $quantite = $produitData['quantite'];
                $prixUnitaire = $produit->prix;

                Log::info('Traitement produit:', [
                    'produit_id' => $produit->id,
                    'nom' => $produit->nom,
                    'stock_actuel' => $produit->stock,
                    'quantite_demandee' => $quantite,
                    'prix_unitaire' => $prixUnitaire
                ]);

                // CORRECTION : Vérifier le stock disponible
                $stockDisponible = $produit->stock ?? 0;
                if ($stockDisponible < $quantite) {
                    Log::error('Stock insuffisant:', [
                        'produit' => $produit->nom,
                        'stock_disponible' => $stockDisponible,
                        'quantite_demandee' => $quantite
                    ]);
                    throw new \Exception("Stock insuffisant pour le produit: {$produit->nom}. Stock disponible: {$stockDisponible}, quantité demandée: {$quantite}");
                }

                $sousTotal = $quantite * $prixUnitaire;
                $total += $sousTotal;

                $produitsData[] = [
                    'produit_id' => $produit->id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $prixUnitaire,
                    'produit' => $produit,
                    'sous_total' => $sousTotal
                ];

                Log::info('Produit validé:', [
                    'produit_id' => $produit->id,
                    'sous_total' => $sousTotal
                ]);
            }

            // Créer la commande avec le total calculé
            $request['total'] = $total;

            Log::info('Création de la commande:', [
                'total' => $total,
                'user_id' => $request['user_id'],
                'mode_paiement' => $request['mode_paiement']
            ]);

            $commande = Commande::create($request);

            Log::info('Commande créée:', ['commande_id' => $commande->id]);

            // Créer les enregistrements dans commande_produits
            foreach ($produitsData as $produitData) {
                $commandeProduit = CommandeProduit::create([
                    'commande_id' => $commande->id,
                    'produit_id' => $produitData['produit_id'],
                    'quantite' => $produitData['quantite'],
                    'prix_unitaire' => $produitData['prix_unitaire'],
                ]);

                Log::info('CommandeProduit créé:', [
                    'commande_produit_id' => $commandeProduit->id,
                    'produit_id' => $produitData['produit_id'],
                    'quantite' => $produitData['quantite']
                ]);

                // Décrémenter le stock du produit
                $ancienStock = $produitData['produit']->stock;
                $produitData['produit']->decrement('stock', $produitData['quantite']);

                Log::info('Stock mis à jour:', [
                    'produit_id' => $produitData['produit_id'],
                    'ancien_stock' => $ancienStock,
                    'nouveau_stock' => $produitData['produit']->fresh()->stock,
                    'quantite_decrementee' => $produitData['quantite']
                ]);
            }

            // Charger les relations pour le retour
            $commandeComplete = $commande->load(['user', 'commandeProduits.produit']);

            Log::info('CommandeService::store - Succès:', [
                'commande_id' => $commande->id,
                'total_final' => $total,
                'nombre_produits' => count($produitsData)
            ]);

            return $commandeComplete;
        });
    }

    public function show(string $id)
    {
        return Commande::with(['user', 'commandeProduits.produit', 'livraison', 'facture'])->find($id);
    }

    public function update(array $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $commande = $this->show($id);

            if (!$commande) {
                throw new \Exception("Commande non trouvée");
            }

            // Si des produits sont fournis dans la mise à jour
            if (isset($request['produits'])) {
                $produits = $request['produits'];
                unset($request['produits']);

                // Restaurer le stock des anciens produits
                foreach ($commande->commandeProduits as $ancienProduit) {
                    $ancienProduit->produit->increment('stock', $ancienProduit->quantite);
                    Log::info('Stock restauré:', [
                        'produit_id' => $ancienProduit->produit_id,
                        'quantite_restauree' => $ancienProduit->quantite
                    ]);
                }

                // Supprimer les anciens enregistrements commande_produits
                $commande->commandeProduits()->delete();

                // Recalculer le total et créer les nouveaux enregistrements
                $total = 0;
                foreach ($produits as $produitData) {
                    $produit = Produit::findOrFail($produitData['produit_id']);
                    $quantite = $produitData['quantite'];
                    $prixUnitaire = $produit->prix;

                    // CORRECTION : Vérifier le stock disponible
                    $stockDisponible = $produit->stock ?? 0;
                    if ($stockDisponible < $quantite) {
                        throw new \Exception("Stock insuffisant pour le produit: {$produit->nom}. Stock disponible: {$stockDisponible}, quantité demandée: {$quantite}");
                    }

                    $sousTotal = $quantite * $prixUnitaire;
                    $total += $sousTotal;

                    CommandeProduit::create([
                        'commande_id' => $commande->id,
                        'produit_id' => $produit->id,
                        'quantite' => $quantite,
                        'prix_unitaire' => $prixUnitaire,
                    ]);

                    $produit->decrement('stock', $quantite);
                }

                $request['total'] = $total;
            }

            $commande->update($request);
            return $commande->load(['user', 'commandeProduits.produit']);
        });
    }

    public function destroy(int $id)
    {
        return DB::transaction(function () use ($id) {
            $commande = Commande::with('commandeProduits.produit')->find($id);

            if (!$commande) {
                throw new \Exception("Commande non trouvée");
            }

            // Restaurer le stock des produits
            foreach ($commande->commandeProduits as $commandeProduit) {
                $commandeProduit->produit->increment('stock', $commandeProduit->quantite);
                Log::info('Stock restauré lors de la suppression:', [
                    'produit_id' => $commandeProduit->produit_id,
                    'quantite_restauree' => $commandeProduit->quantite
                ]);
            }

            // Supprimer la commande (les commande_produits seront supprimés en cascade)
            $commande->delete();

            Log::info('Commande supprimée:', ['commande_id' => $id]);
        });
    }

    // Méthodes utilitaires supplémentaires
    public function getCommandesByUser(int $userId)
    {
        return Commande::with(['commandeProduits.produit'])
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function updateStatut(int $commandeId, string $nouveauStatut)
    {
        $commande = Commande::findOrFail($commandeId);
        $commande->update(['statut' => $nouveauStatut]);

        Log::info('Statut de commande mis à jour:', [
            'commande_id' => $commandeId,
            'nouveau_statut' => $nouveauStatut
        ]);

        return $commande;
    }

    public function calculerTotalCommande(array $produits)
    {
        $total = 0;
        foreach ($produits as $produitData) {
            $produit = Produit::findOrFail($produitData['produit_id']);
            $total += $produit->prix * $produitData['quantite'];
        }
        return $total;
    }

    public function getCommandesByClientId($clientId)
    {
        return Commande::with([
            'commandeProduits.produit:id,nom,prix,image',
            'livraison:id,commande_id,adresse,statut,date_livraison',
            'facture:id,commande_id,numero_facture,montant'
        ])
            ->where('user_id', $clientId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Vérifier la disponibilité des produits avant création de commande
     */
    public function verifierDisponibiliteProduits(array $produits): array
    {
        $produitsIndisponibles = [];

        foreach ($produits as $produitData) {
            $produit = Produit::find($produitData['produit_id']);

            if (!$produit) {
                $produitsIndisponibles[] = "Produit ID {$produitData['produit_id']} introuvable";
                continue;
            }

            $stockDisponible = $produit->stock ?? 0;
            $quantiteDemandee = $produitData['quantite'];

            if ($stockDisponible < $quantiteDemandee) {
                $produitsIndisponibles[] = "{$produit->nom}: stock {$stockDisponible}, demandé {$quantiteDemandee}";
            }
        }

        return [
            'disponible' => empty($produitsIndisponibles),
            'produits_indisponibles' => $produitsIndisponibles
        ];
    }
}
