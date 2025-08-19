<?php

use App\Http\Controllers\AuthController;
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


Route::apiResource("/produit",\App\Http\Controllers\ProduitController::class);
Route::apiResource("/categorie",\App\Http\Controllers\CategorieController::class);
Route::apiResource("/commande",\App\Http\Controllers\CommandeController::class);
Route::apiResource("/commandeproduit",\App\Http\Controllers\CommandeController::class);
Route::apiResource("/livraison",\App\Http\Controllers\LivraisonController::class);
Route::apiResource("/message",\App\Http\Controllers\MessageController::class);
Route::apiResource("/facture",\App\Http\Controllers\FactureController::class);
Route::apiResource("/promotion",\App\Http\Controllers\PromotionController::class);
Route::apiResource("/pack",\App\Http\Controllers\PackController::class);
Route::apiResource("/promotionproduit",\App\Http\Controllers\PromotionController::class);
Route::apiResource("/packproduit",\App\Http\Controllers\PackController::class);
