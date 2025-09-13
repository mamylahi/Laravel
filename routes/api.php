<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatIAController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\PanierController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register']);
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login']);

Route::get('/user', [AuthController::class, 'getAuthenticatedUser'])->middleware('auth:api');
Route::post('/logout',  [AuthController::class, 'logout'])->middleware('auth:api');

Route::apiResource("/users",\App\Http\Controllers\AuthController::class);


Route::apiResource("/produit",\App\Http\Controllers\ProduitController::class)->middleware('auth:api');
Route::apiResource("/categorie",\App\Http\Controllers\CategorieController::class)->middleware('auth:api');
Route::apiResource("/commande",\App\Http\Controllers\CommandeController::class)->middleware('auth:api');
Route::get('/clients/{clientId}/commandes', [CommandeController::class, 'getCommandesClient'])->middleware('auth:api');
Route::put('/commandes/{commandeId}/statut', [CommandeController::class, 'updateStatut'])->middleware('auth:api');
Route::apiResource("/commandeproduit",\App\Http\Controllers\CommandeController::class)->middleware('auth:api');
Route::apiResource("/livraison",\App\Http\Controllers\LivraisonController::class)->middleware('auth:api');
Route::apiResource("/facture",\App\Http\Controllers\FactureController::class)->middleware('auth:api');
Route::apiResource("/promotion",\App\Http\Controllers\PromotionController::class)->middleware('auth:api');
Route::apiResource("/pack",\App\Http\Controllers\PackController::class)->middleware('auth:api');
Route::apiResource("/promotionproduit",\App\Http\Controllers\PromotionController::class)->middleware('auth:api');
Route::apiResource("/packproduit",\App\Http\Controllers\PackController::class)->middleware('auth:api');

Route::post('/panier/valider', [PanierController::class, 'validerPanier'])->middleware('auth:api');

// Vérifier la disponibilité d'un produit
Route::post('/panier/verifier-disponibilite', [PanierController::class, 'verifierDisponibilite'])->middleware('auth:api');

// Calculer le total du panier
Route::post('/panier/calculer-total', [PanierController::class, 'calculerTotal'])->middleware('auth:api');

// Finaliser le panier en commandes
Route::post('/panier/finaliser-commande', [PanierController::class, 'finaliserPanier'])->middleware('auth:api');

// Obtenir les détails d'un produit
Route::get('/panier/produit/{produitId}', [PanierController::class, 'obtenirProduit'])->middleware('auth:api');

// Obtenir les détails de plusieurs produits
Route::post('/panier/produits', [PanierController::class, 'obtenirPlusieursProduits'])->middleware('auth:api');

// Statistiques du panier
Route::post('/panier/statistiques', [PanierController::class, 'statistiquesPanier'])->middleware('auth:api');

// Vider le panier
Route::delete('/panier/vider', [PanierController::class, 'viderPanier'])->middleware('auth:api');


// Routes Chat IA (protégées par authentification JWT)
Route::middleware(['auth:api'])->prefix('chat')->group(function () {

    // Gestion des messages
    Route::post('/message', [ChatIAController::class, 'sendMessage']);
    Route::get('/help', [ChatIAController::class, 'getHelp']);
    Route::get('/suggestions', [ChatIAController::class, 'getSuggestions']);

    // Gestion des conversations
    Route::get('/conversations', [ChatIAController::class, 'getConversations']);
    Route::post('/conversations', [ChatIAController::class, 'createConversation']);
    Route::get('/conversations/{id}', [ChatIAController::class, 'getConversationMessages']);
    Route::patch('/conversations/{id}/archive', [ChatIAController::class, 'archiveConversation']);
    Route::delete('/conversations/{id}', [ChatIAController::class, 'deleteConversation']);

    // Gestion des automatisations (admin seulement)
    Route::middleware(['admin'])->prefix('automations')->group(function () {
        Route::get('/', [ChatIAController::class, 'getAutomations']);
        Route::post('/', [ChatIAController::class, 'createAutomation']);
        Route::put('/{id}', [ChatIAController::class, 'updateAutomation']);
        Route::delete('/{id}', [ChatIAController::class, 'deleteAutomation']);
        Route::patch('/{id}/toggle', [ChatIAController::class, 'toggleAutomation']);
        Route::post('/{id}/test', [ChatIAController::class, 'testAutomation']);
    });
});
