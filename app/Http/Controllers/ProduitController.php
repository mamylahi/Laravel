<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProduitRequest;
use App\Services\ProduitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProduitController extends Controller
{
    protected $produitService;

    public function __construct()
    {
        $this->produitService = new ProduitService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $produits = $this->produitService->index();
            return response()->json($produits, 200);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des produits: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erreur lors de la récupération des produits',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProduitRequest $request)
    {
        try {
            // Les données sont déjà validées par ProduitRequest
            $validatedData = $request->validated();

            // Ajouter le fichier image aux données validées
            if ($request->hasFile('image')) {
                $validatedData['image'] = $request->file('image');
            }

            $produit = $this->produitService->store($validatedData);

            return response()->json([
                'message' => 'Produit créé avec succès',
                'produit' => $produit
            ], 201);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du produit: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erreur lors de la création du produit',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $produit = $this->produitService->show($id);

            if (!$produit) {
                return response()->json([
                    'error' => 'Produit non trouvé'
                ], 404);
            }

            return response()->json($produit, 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du produit: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erreur lors de la récupération du produit',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProduitRequest $request, string $id)
    {
        try {
            // Les données sont déjà validées par ProduitRequest
            $validatedData = $request->validated();

            // Ajouter le fichier image aux données validées si présent
            if ($request->hasFile('image')) {
                $validatedData['image'] = $request->file('image');
            }

            $produit = $this->produitService->update($validatedData, $id);

            return response()->json([
                "message" => "Produit modifié avec succès",
                "produit" => $produit,
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la modification du produit: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erreur lors de la modification du produit',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $result = $this->produitService->destroy((int)$id);

            if ($result) {
                return response()->json([
                    'message' => 'Produit supprimé avec succès'
                ], 200);
            } else {
                return response()->json([
                    'error' => 'Produit non trouvé'
                ], 404);
            }

        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du produit: ' . $e->getMessage());
            return response()->json([
                'error' => 'Erreur lors de la suppression du produit',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
