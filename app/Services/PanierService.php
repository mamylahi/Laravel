<?php

namespace App\Services;

use App\Models\Produit;
use App\Models\Commande;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PanierService
{
    protected $commandeService;

    /**
     * Constructor avec injection de dépendance
     */
    public function __construct(CommandeService $commandeService)
    {
        $this->commandeService = $commandeService;
    }

    /**
     * Valider les articles du panier et récupérer leurs détails
     */
    public function validerArticlesPanier(array $articles): array
    {
        $panierDetails = [];
        $totalGeneral = 0;
        $articlesValides = 0;

        foreach ($articles as $article) {
            $produit = Produit::find($article['produit_id']);

            if (!$produit) {
                continue;
            }

            $quantite = (int) $article['quantite'];
            $prixUnitaire = $produit->prix;
            $sousTotal = $prixUnitaire * $quantite;
            $stockDisponible = $produit->stock ?? 0;

            // CORRECTION : Vérifier le stock au lieu du statut
            $disponible = $stockDisponible > 0 && $stockDisponible >= $quantite;

            $articleDetail = [
                'produit_id' => $produit->id,
                'nom' => $produit->nom,
                'description' => $produit->description,
                'prix_unitaire' => $prixUnitaire,
                'quantite' => $quantite,
                'sous_total' => $sousTotal,
                'image' => $produit->image,
                'disponible' => $disponible,
                'stock_disponible' => $stockDisponible,
                'statut' => $disponible ? 'disponible' : 'stock_insuffisant'
            ];

            $panierDetails[] = $articleDetail;

            if ($disponible) {
                $totalGeneral += $sousTotal;
                $articlesValides++;
            }
        }

        return [
            'articles' => $panierDetails,
            'nombre_articles' => count($panierDetails),
            'articles_valides' => $articlesValides,
            'total_general' => $totalGeneral
        ];
    }

    /**
     * Vérifier la disponibilité d'un produit spécifique
     */
    public function verifierDisponibiliteProduit(int $produitId, int $quantite = 1): array
    {
        $produit = Produit::find($produitId);

        if (!$produit) {
            throw new \Exception('Produit introuvable');
        }

        $stockDisponible = $produit->stock ?? 0;
        $disponible = $stockDisponible > 0 && $stockDisponible >= $quantite;

        return [
            'produit_id' => $produit->id,
            'nom' => $produit->nom,
            'prix' => $produit->prix,
            'disponible' => $disponible,
            'stock_disponible' => $stockDisponible,
            'quantite_demandee' => $quantite,
            'sous_total' => $disponible ? ($produit->prix * $quantite) : 0
        ];
    }

    /**
     * Calculer le total du panier
     */
    public function calculerTotalPanier(array $articles): array
    {
        $total = 0;
        $details = [];
        $articlesDisponibles = 0;
        $articlesIndisponibles = 0;

        foreach ($articles as $article) {
            $produit = Produit::find($article['produit_id']);

            if (!$produit) {
                continue;
            }

            $quantite = (int) $article['quantite'];
            $sousTotal = $produit->prix * $quantite;
            $stockDisponible = $produit->stock ?? 0;
            $disponible = $stockDisponible > 0 && $stockDisponible >= $quantite;

            $detail = [
                'produit_id' => $produit->id,
                'nom' => $produit->nom,
                'prix_unitaire' => $produit->prix,
                'quantite' => $quantite,
                'sous_total' => $sousTotal,
                'disponible' => $disponible,
                'stock_disponible' => $stockDisponible
            ];

            $details[] = $detail;

            if ($disponible) {
                $total += $sousTotal;
                $articlesDisponibles++;
            } else {
                $articlesIndisponibles++;
            }
        }

        return [
            'details' => $details,
            'total' => $total,
            'nombre_articles' => count($details),
            'articles_disponibles' => $articlesDisponibles,
            'articles_indisponibles' => $articlesIndisponibles
        ];
    }

    /**
     * Finaliser le panier en créant les commandes via CommandeService
     */
    public function finaliserPanier(array $articles, string $modePaiement, ?int $userId = null): array
    {
        Log::info('PanierService::finaliserPanier - Début', [
            'articles' => $articles,
            'mode_paiement_frontend' => $modePaiement,
            'user_id' => $userId
        ]);

        $user = $userId ? \App\Models\User::find($userId) : Auth::user();

        if (!$user) {
            throw new \Exception('Utilisateur non authentifié');
        }

        // Vérifier que tous les produits sont disponibles
        $verification = $this->verifierTousLesProduits($articles);
        if (!$verification['tous_disponibles']) {
            throw new \Exception('Certains produits ne sont plus disponibles: ' . implode(', ', $verification['produits_indisponibles']));
        }

        // CORRECTION : Mapper le mode de paiement vers les valeurs de l'enum DB
        $modePaiementDB = $this->mapperModePaiementVersDB($modePaiement);

        // Préparer les données pour CommandeService
        $commandeData = [
            'user_id' => $user->id,
            'statut' => 'EN_PREPARATION', // Utiliser les valeurs de l'enum statut aussi
            'mode_paiement' => $modePaiementDB, // Valeur mappée pour la DB
            'produits' => []
        ];

        Log::info('Données préparées pour CommandeService:', [
            'mode_paiement_original' => $modePaiement,
            'mode_paiement_db' => $modePaiementDB,
            'statut' => $commandeData['statut']
        ]);

        // Préparer les produits pour la commande
        foreach ($articles as $article) {
            $produit = Produit::find($article['produit_id']);
            $quantite = (int) $article['quantite'];

            $commandeData['produits'][] = [
                'produit_id' => $produit->id,
                'quantite' => $quantite
            ];
        }

        try {
            // Utiliser CommandeService pour créer la commande
            Log::info('Appel CommandeService::store depuis PanierService');
            $commande = $this->commandeService->store($commandeData);

            // Formater la réponse
            $commandesDetails = [];
            $totalGeneral = 0;

            foreach ($commande->commandeProduits as $commandeProduit) {
                $sousTotal = $commandeProduit->prix_unitaire * $commandeProduit->quantite;
                $commandesDetails[] = [
                    'commande_id' => $commande->id,
                    'produit_id' => $commandeProduit->produit_id,
                    'nom_produit' => $commandeProduit->produit->nom,
                    'quantite' => $commandeProduit->quantite,
                    'prix_unitaire' => $commandeProduit->prix_unitaire,
                    'sous_total' => $sousTotal,
                    'statut' => $commande->statut
                ];
                $totalGeneral += $sousTotal;
            }

            Log::info('PanierService::finaliserPanier - Succès', [
                'commande_id' => $commande->id,
                'total_general' => $totalGeneral
            ]);

            return [
                'commandes' => $commandesDetails,
                'total_general' => $totalGeneral,
                'nombre_commandes' => count($commandesDetails),
                'user_id' => $user->id,
                'mode_paiement' => $modePaiement, // Retourner la valeur frontend originale
                'commande_principale' => $commande
            ];

        } catch (\Exception $e) {
            Log::error('Erreur dans PanierService::finaliserPanier', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('Erreur lors de la création de la commande: ' . $e->getMessage());
        }
    }
    /**
     * Vérifier que tous les produits du panier sont disponibles
     */
    private function verifierTousLesProduits(array $articles): array
    {
        $produitsIndisponibles = [];
        $tousDisponibles = true;

        foreach ($articles as $article) {
            $produit = Produit::find($article['produit_id']);

            if (!$produit) {
                $produitsIndisponibles[] = 'Produit inconnu (ID: ' . $article['produit_id'] . ')';
                $tousDisponibles = false;
                continue;
            }

            $quantiteDemandee = (int) $article['quantite'];
            $stockDisponible = $produit->stock ?? 0;

            // CORRECTION : Vérifier le stock au lieu du statut
            if ($stockDisponible <= 0 || $stockDisponible < $quantiteDemandee) {
                $produitsIndisponibles[] = $produit->nom . " (stock: $stockDisponible, demandé: $quantiteDemandee)";
                $tousDisponibles = false;
            }

            Log::info('Vérification produit dans panier:', [
                'produit_id' => $produit->id,
                'nom' => $produit->nom,
                'stock_disponible' => $stockDisponible,
                'quantite_demandee' => $quantiteDemandee,
                'disponible' => $stockDisponible >= $quantiteDemandee
            ]);
        }

        return [
            'tous_disponibles' => $tousDisponibles,
            'produits_indisponibles' => $produitsIndisponibles
        ];
    }

    /**
     * Obtenir les détails complets d'un produit
     */
    public function obtenirDetailsProduit(int $produitId): array
    {
        $produit = Produit::find($produitId);

        if (!$produit) {
            throw new \Exception('Produit introuvable');
        }

        $stockDisponible = $produit->stock ?? 0;
        $disponible = $stockDisponible > 0;

        return [
            'id' => $produit->id,
            'nom' => $produit->nom,
            'description' => $produit->description,
            'prix' => $produit->prix,
            'image' => $produit->image,
            'stock_disponible' => $stockDisponible,
            'disponible' => $disponible,
            'statut' => $disponible ? 'disponible' : 'stock_insuffisant',
            'created_at' => $produit->created_at,
            'updated_at' => $produit->updated_at
        ];
    }

    /**
     * Obtenir les détails de plusieurs produits
     */
    public function obtenirDetailsPlusieursProduits(array $produitsIds): array
    {
        $produits = Produit::whereIn('id', $produitsIds)->get();
        $details = [];

        foreach ($produits as $produit) {
            $stockDisponible = $produit->stock ?? 0;
            $disponible = $stockDisponible > 0;

            $details[] = [
                'id' => $produit->id,
                'nom' => $produit->nom,
                'description' => $produit->description,
                'prix' => $produit->prix,
                'image' => $produit->image,
                'stock_disponible' => $stockDisponible,
                'disponible' => $disponible,
                'statut' => $disponible ? 'disponible' : 'stock_insuffisant'
            ];
        }

        return $details;
    }

    /**
     * Calculer les statistiques du panier
     */
    public function calculerStatistiquesPanier(array $articles): array
    {
        $stats = [
            'nombre_total_articles' => 0,
            'nombre_produits_differents' => count($articles),
            'prix_moyen' => 0,
            'article_plus_cher' => null,
            'article_moins_cher' => null,
            'total_general' => 0
        ];

        if (empty($articles)) {
            return $stats;
        }

        $produits = [];
        $prixMax = 0;
        $prixMin = PHP_FLOAT_MAX;
        $sommeTotal = 0;

        foreach ($articles as $article) {
            $produit = Produit::find($article['produit_id']);

            if (!$produit) {
                continue;
            }

            $stockDisponible = $produit->stock ?? 0;
            $quantite = (int) $article['quantite'];

            // Ne compter que les produits disponibles
            if ($stockDisponible <= 0 || $stockDisponible < $quantite) {
                continue;
            }

            $sousTotal = $produit->prix * $quantite;

            $stats['nombre_total_articles'] += $quantite;
            $sommeTotal += $sousTotal;

            if ($produit->prix > $prixMax) {
                $prixMax = $produit->prix;
                $stats['article_plus_cher'] = [
                    'nom' => $produit->nom,
                    'prix' => $produit->prix
                ];
            }

            if ($produit->prix < $prixMin) {
                $prixMin = $produit->prix;
                $stats['article_moins_cher'] = [
                    'nom' => $produit->nom,
                    'prix' => $produit->prix
                ];
            }

            $produits[] = $produit->prix;
        }

        $stats['total_general'] = $sommeTotal;
        $stats['prix_moyen'] = !empty($produits) ? array_sum($produits) / count($produits) : 0;

        return $stats;
    }

    private function mapperModePaiementVersDB(string $modePaiement): string
    {
        $mapping = [
            'especes' => 'LIVRAISON',        // Espèces = paiement à la livraison
            'carte' => 'EN_LIGNE',          // Carte = paiement en ligne
            'mobile_money' => 'EN_LIGNE',   // Mobile Money = paiement en ligne
            'virement' => 'EN_LIGNE'        // Virement = paiement en ligne
        ];

        $mapped = $mapping[$modePaiement] ?? 'LIVRAISON';

        Log::info('Mapping mode de paiement:', [
            'frontend' => $modePaiement,
            'database' => $mapped
        ]);

        return $mapped;
    }
}
