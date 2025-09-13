<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommandeRequest;
use App\Models\Commande;
use App\Services\CommandeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommandeController extends Controller
{
    protected $commandeService;
    /**
     * Display a listing of the resource.
     */
    public function __construct()
    {
         $this->commandeService = new CommandeService();
    }
    public function index()
    {
       $commande = $this->commandeService->index();
       return response()->json($commande,status: 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CommandeRequest $request)
    {
        $commande = $this->commandeService->store($request->validated());
        return response()->json($commande,status: 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $commande = $this->commandeService->show($id);
        return response()->json($commande,status: 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CommandeRequest $request, string $id)
    {
        $commande = $this->commandeService->update($request->validated() ,$id);
        return response()->json([
            "message" => "commande modifiée",
            "commande" => $commande,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $commande = $this->commandeService->destroy($id);
        return response()->json("commande supprimée", 204);
    }

    public function getCommandesClient($clientId)
    {
        try {
            $commandes = $this->commandeService->getCommandesByClientId($clientId);

            return response()->json([
                'success' => true,
                'data' => $commandes,
                'message' => 'Commandes récupérées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Mettre à jour le statut d'une commande
     */
    public function updateStatut(Request $request, int $commandeId)
    {
        $validator = Validator::make($request->all(), [
            'statut' => 'required|string|in:EN_PREPARATION,PRETE,EN_LIVRAISON,LIVREE'
        ], [
            'statut.required' => 'Le nouveau statut est requis.',
            'statut.in' => 'Le statut doit être : EN_PREPARATION, PRETE, EN_LIVRAISON ou LIVREE.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $nouveauStatut = $request->input('statut');

            // Utiliser le service pour mettre à jour le statut
            $commande = $this->commandeService->updateStatut($commandeId, $nouveauStatut);

            return response()->json([
                'success' => true,
                'data' => [
                    'commande_id' => $commande->id,
                    'nouveau_statut' => $commande->statut,
                    'updated_at' => $commande->updated_at
                ],
                'message' => 'Statut de la commande mis à jour avec succès'
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Commande non trouvée'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du statut',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

