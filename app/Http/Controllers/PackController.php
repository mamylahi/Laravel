<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackRequest;
use App\Services\PackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PackController extends Controller
{
    protected $packService;

    public function __construct()
    {
        $this->packService = new PackService();
    }

    public function index()
    {
        try {
            $packs = $this->packService->index();
            return response()->json($packs, 200);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des packs: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la récupération des packs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            Log::info('=== DÉBUT STORE PACK ===');
            Log::info('Données reçues:', $request->all());
            Log::info('Fichiers reçus:', $request->allFiles());

            // Validation des données
            $rules = [
                'nom' => 'required|string|min:3|max:255',
                'description' => 'nullable|string|max:1000',
                'prix' => 'required|numeric|min:0.01',
                'prix_original' => 'required|numeric|min:0.01',
                'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            ];

            $validator = \Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                Log::error('Erreurs de validation:', $validator->errors()->toArray());
                return response()->json([
                    'message' => 'Erreur de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Validation métier
            if ($request->input('prix') > $request->input('prix_original')) {
                return response()->json([
                    'message' => 'Le prix de vente ne peut pas être supérieur au prix original',
                    'errors' => ['prix' => ['Le prix de vente ne peut pas être supérieur au prix original']]
                ], 422);
            }

            // Préparer les données pour le service
            $packData = [
                'nom' => $request->input('nom'),
                'description' => $request->input('description', ''),
                'prix' => (float) $request->input('prix'),
                'prix_original' => (float) $request->input('prix_original'),
            ];

            // Ajouter le fichier image directement
            if ($request->hasFile('image')) {
                $packData['image'] = $request->file('image');
                Log::info('Image ajoutée aux données du pack');
            }

            // Traitement des produits
            $produits = [];

            // Extraction des produits du format Angular
            foreach ($request->all() as $key => $value) {
                if (preg_match('/^produits\[(\d+)\]\[(id|quantite)\]$/', $key, $matches)) {
                    $index = $matches[1];
                    $field = $matches[2];
                    $produits[$index][$field] = $value;
                }
            }

            if (!empty($produits)) {
                $packData['produits'] = array_values($produits);
                Log::info('Produits extraits:', $packData['produits']);
            }

            // Alternative: produits depuis JSON
            elseif ($request->has('produits')) {
                $produitsJson = $request->input('produits');
                if (is_string($produitsJson)) {
                    $produits = json_decode($produitsJson, true);
                } else {
                    $produits = $produitsJson;
                }

                if (!empty($produits)) {
                    $packData['produits'] = $produits;
                    Log::info('Produits depuis JSON:', $produits);
                }
            }

            Log::info('Données finales pour le service:', array_merge($packData, ['image' => 'FILE_OBJECT']));

            // Créer le pack via le service
            $pack = $this->packService->store($packData);

            return response()->json([
                'message' => 'Pack créé avec succès',
                'pack' => $pack
            ], 201);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du pack: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'message' => 'Erreur lors de la création du pack',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(string $id)
    {
        try {
            $pack = $this->packService->show($id);

            if (!$pack) {
                return response()->json([
                    'message' => 'Pack non trouvé'
                ], 404);
            }

            return response()->json($pack, 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du pack: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la récupération du pack',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, string $id)
    {
        try {
            Log::info('=== DÉBUT UPDATE PACK ===');
            Log::info('ID du pack: ' . $id);
            Log::info('Données reçues:', $request->all());
            Log::info('Fichiers reçus:', $request->allFiles());

            // Récupérer le pack existant
            $existingPack = $this->packService->show($id);
            if (!$existingPack) {
                return response()->json(['message' => 'Pack non trouvé'], 404);
            }

            // Validation pour la mise à jour
            $rules = [
                'nom' => 'sometimes|required|string|min:3|max:255',
                'description' => 'nullable|string|max:1000',
                'prix' => 'sometimes|required|numeric|min:0.01',
                'prix_original' => 'sometimes|required|numeric|min:0.01',
                'image' => 'sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            ];

            $validator = \Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Erreur de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Préparer les données pour la mise à jour
            $updateData = [];

            if ($request->has('nom')) {
                $updateData['nom'] = $request->input('nom');
            }

            if ($request->has('description')) {
                $updateData['description'] = $request->input('description', '');
            }

            if ($request->has('prix')) {
                $updateData['prix'] = (float) $request->input('prix');
            }

            if ($request->has('prix_original')) {
                $updateData['prix_original'] = (float) $request->input('prix_original');
            }

            // Validation métier
            $prix = $request->input('prix', $existingPack->prix);
            $prixOriginal = $request->input('prix_original', $existingPack->prix_original);

            if ($prix > $prixOriginal) {
                return response()->json([
                    'message' => 'Le prix de vente ne peut pas être supérieur au prix original',
                    'errors' => ['prix' => ['Le prix de vente ne peut pas être supérieur au prix original']]
                ], 422);
            }

            // Gestion de l'image (optionnelle en mise à jour)
            if ($request->hasFile('image')) {
                $updateData['image'] = $request->file('image');
                Log::info('Nouvelle image reçue pour mise à jour');
            }

            // Traitement des produits
            $produits = [];

            foreach ($request->all() as $key => $value) {
                if (preg_match('/^produits\[(\d+)\]\[(id|quantite)\]$/', $key, $matches)) {
                    $index = $matches[1];
                    $field = $matches[2];
                    $produits[$index][$field] = $value;
                }
            }

            if (!empty($produits)) {
                $updateData['produits'] = array_values($produits);
                Log::info('Produits pour mise à jour:', $updateData['produits']);
            }
            elseif ($request->has('produits')) {
                $produitsJson = $request->input('produits');
                if (is_string($produitsJson)) {
                    $produits = json_decode($produitsJson, true);
                } else {
                    $produits = $produitsJson;
                }

                if (!empty($produits)) {
                    $updateData['produits'] = $produits;
                }
            }

            // Mettre à jour via le service
            $pack = $this->packService->update($updateData, $id);

            return response()->json([
                "message" => "Pack modifié avec succès",
                "pack" => $pack,
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la modification du pack: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la modification du pack',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->packService->destroy($id);

            return response()->json([
                'message' => 'Pack supprimé avec succès'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du pack: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la suppression du pack',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des packs
     */
    public function statistics()
    {
        try {
            $stats = $this->packService->getPackStats();
            return response()->json($stats, 200);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des statistiques: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erreur lors de la récupération des statistiques',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
