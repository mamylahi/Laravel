<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommandeRequest;
use App\Models\Commande;
use App\Services\CommandeService;
use Illuminate\Http\Request;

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
    public function update(Request $request, string $id)
    {
        $commande = $this->commandeService->update($id ,$request->validated());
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
}
