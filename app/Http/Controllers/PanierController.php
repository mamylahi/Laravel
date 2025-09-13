<?php

namespace App\Http\Controllers;

use App\Services\PanierService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class PanierController extends Controller
{
    protected $panierService;

    public function __construct(PanierService $panierService)
    {
        $this->panierService = $panierService;
    }

    /**
     * Valider les articles du panier et retourner les détails complets
     */
    public function validerPanier(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'articles' => 'required|array|min:1',
            'articles.*.produit_id' => 'required|integer|exists:produits,id',
            'articles.*.quantite' => 'required|integer|min:1|max:99'
        ], [
            'articles.required' => 'Le panier ne peut pas être vide.',
            'articles.min' => 'Le panier doit contenir au moins un article.',
            'articles.*.produit_id.required' => 'L\'ID du produit est requis.',
            'articles.*.produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'articles.*.produit_id.exists' => 'Le produit sélectionné n\'existe pas.',
            'articles.*.quantite.required' => 'La quantité est requise.',
            'articles.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'articles.*.quantite.min' => 'La quantité doit être d\'au moins 1.',
            'articles.*.quantite.max' => 'La quantité ne peut pas dépasser 99.'
        ]);

        if ($validator->fails()) {
            Log::warning('Validation échouée pour valider panier:', [
                'données' => $request->all(),
                'erreurs' => $validator->errors()->toArray()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Données du panier invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $articles = $request->input('articles');
            $resultat = $this->panierService->validerArticlesPanier($articles);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => 'Panier validé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur validation panier:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation du panier',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Vérifier la disponibilité d'un produit avant ajout au panier
     */
    public function verifierDisponibilite(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'produit_id' => 'required|integer|exists:produits,id',
            'quantite' => 'integer|min:1|max:99'
        ], [
            'produit_id.required' => 'L\'ID du produit est requis.',
            'produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'produit_id.exists' => 'Le produit sélectionné n\'existe pas.',
            'quantite.integer' => 'La quantité doit être un nombre entier.',
            'quantite.min' => 'La quantité doit être d\'au moins 1.',
            'quantite.max' => 'La quantité ne peut pas dépasser 99.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $produitId = $request->input('produit_id');
            $quantite = $request->input('quantite', 1);

            $resultat = $this->panierService->verifierDisponibiliteProduit($produitId, $quantite);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => $resultat['disponible'] ? 'Produit disponible' : 'Produit non disponible'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur vérification disponibilité:', [
                'produit_id' => $request->input('produit_id'),
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la vérification',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculer le total du panier
     */
    public function calculerTotal(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'articles' => 'required|array|min:1',
            'articles.*.produit_id' => 'required|integer|exists:produits,id',
            'articles.*.quantite' => 'required|integer|min:1'
        ], [
            'articles.required' => 'Le panier ne peut pas être vide.',
            'articles.min' => 'Le panier doit contenir au moins un article.',
            'articles.*.produit_id.required' => 'L\'ID du produit est requis.',
            'articles.*.produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'articles.*.produit_id.exists' => 'Le produit sélectionné n\'existe pas.',
            'articles.*.quantite.required' => 'La quantité est requise.',
            'articles.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'articles.*.quantite.min' => 'La quantité doit être d\'au moins 1.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $articles = $request->input('articles');
            $resultat = $this->panierService->calculerTotalPanier($articles);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => 'Total calculé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur calcul total panier:', [
                'message' => $e->getMessage(),
                'articles' => $request->input('articles')
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Finaliser le panier en créant les commandes
     */
    public function finaliserPanier(Request $request)
    {
        // Log des données reçues pour debug
        Log::info('Finalisation panier - Données reçues:', $request->all());

        $validator = Validator::make($request->all(), [
            'articles' => 'required|array|min:1',
            'articles.*.produit_id' => 'required|integer|exists:produits,id',
            'articles.*.quantite' => 'required|integer|min:1',
            'mode_paiement' => 'required|string|in:especes,carte,mobile_money,virement'
        ], [
            'articles.required' => 'Le panier ne peut pas être vide.',
            'articles.min' => 'Le panier doit contenir au moins un article.',
            'articles.*.produit_id.required' => 'L\'ID du produit est requis.',
            'articles.*.produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'articles.*.produit_id.exists' => 'Le produit sélectionné n\'existe pas.',
            'articles.*.quantite.required' => 'La quantité est requise.',
            'articles.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'articles.*.quantite.min' => 'La quantité doit être d\'au moins 1.',
            'mode_paiement.required' => 'Le mode de paiement est requis.',
            'mode_paiement.in' => 'Le mode de paiement doit être : espèces, carte, mobile money ou virement.'
        ]);

        if ($validator->fails()) {
            Log::error('Erreurs de validation finalisation panier:', [
                'données' => $request->all(),
                'erreurs' => $validator->errors()->toArray()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Données invalides pour finaliser la commande',
                'errors' => $validator->errors(),
                'received_data' => $request->all() // Pour debug - à retirer en production
            ], 422);
        }

        try {
            $articles = $request->input('articles');
            $modePaiement = $request->input('mode_paiement');

            Log::info('Tentative finalisation panier:', [
                'articles_count' => count($articles),
                'mode_paiement' => $modePaiement
            ]);

            $resultat = $this->panierService->finaliserPanier($articles, $modePaiement);

            Log::info('Finalisation panier réussie:', [
                'commande_id' => $resultat['commande_principale']->id ?? 'N/A',
                'total' => $resultat['total_general']
            ]);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => 'Commandes créées avec succès à partir du panier'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur finalisation panier:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la finalisation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir les détails d'un produit spécifique
     */
    public function obtenirProduit(Request $request, int $produitId): JsonResponse
    {
        try {
            $resultat = $this->panierService->obtenirDetailsProduit($produitId);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => 'Détails du produit récupérés'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur récupération produit:', [
                'produit_id' => $produitId,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du produit',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Obtenir les détails de plusieurs produits
     */
    public function obtenirPlusieursProduits(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'produits_ids' => 'required|array|min:1',
            'produits_ids.*' => 'integer|exists:produits,id'
        ], [
            'produits_ids.required' => 'La liste des IDs de produits est requise.',
            'produits_ids.array' => 'La liste des IDs doit être un tableau.',
            'produits_ids.min' => 'Au moins un ID de produit est requis.',
            'produits_ids.*.integer' => 'Chaque ID de produit doit être un nombre entier.',
            'produits_ids.*.exists' => 'Un ou plusieurs produits n\'existent pas.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'IDs de produits invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $produitsIds = $request->input('produits_ids');
            $resultat = $this->panierService->obtenirDetailsPlusieursProduits($produitsIds);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => 'Détails des produits récupérés'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur récupération plusieurs produits:', [
                'produits_ids' => $request->input('produits_ids'),
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des produits',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculer les statistiques du panier
     */
    public function statistiquesPanier(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'articles' => 'required|array',
            'articles.*.produit_id' => 'required|integer|exists:produits,id',
            'articles.*.quantite' => 'required|integer|min:1'
        ], [
            'articles.required' => 'Les articles du panier sont requis.',
            'articles.array' => 'Les articles doivent être un tableau.',
            'articles.*.produit_id.required' => 'L\'ID du produit est requis.',
            'articles.*.produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'articles.*.produit_id.exists' => 'Un ou plusieurs produits n\'existent pas.',
            'articles.*.quantite.required' => 'La quantité est requise.',
            'articles.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'articles.*.quantite.min' => 'La quantité doit être d\'au moins 1.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $articles = $request->input('articles');
            $resultat = $this->panierService->calculerStatistiquesPanier($articles);

            return response()->json([
                'success' => true,
                'data' => $resultat,
                'message' => 'Statistiques calculées'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur calcul statistiques panier:', [
                'message' => $e->getMessage(),
                'articles_count' => count($request->input('articles', []))
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des statistiques',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Vider le panier (instruction côté client)
     */
    public function viderPanier(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Panier vidé côté client',
            'instruction' => 'Supprimer le localStorage panier_boulangerie'
        ]);
    }

    /**
     * Obtenir le résumé du panier avant finalisation
     */
    public function resumePanier(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'articles' => 'required|array|min:1',
            'articles.*.produit_id' => 'required|integer|exists:produits,id',
            'articles.*.quantite' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $articles = $request->input('articles');

            // Combiner validation et calcul total
            $validation = $this->panierService->validerArticlesPanier($articles);
            $statistiques = $this->panierService->calculerStatistiquesPanier($articles);

            $resume = [
                'validation' => $validation,
                'statistiques' => $statistiques,
                'pret_pour_commande' => $validation['articles_valides'] > 0
            ];

            return response()->json([
                'success' => true,
                'data' => $resume,
                'message' => 'Résumé du panier généré'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur génération résumé panier:', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du résumé',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
