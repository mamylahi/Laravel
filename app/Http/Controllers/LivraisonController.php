<?php

namespace App\Http\Controllers;

use App\Http\Requests\LivraisonRequest;
use App\Services\LivraisonService;
use App\Services\ProduitService;
use Illuminate\Http\Request;

class LivraisonController extends Controller
{
    protected $livraisonService;
    /**
     * Display a listing of the resource.
     */
    public function __construct(){
         $this->livraisonService = new LivraisonService();
    }
    public function index()
    {
        $livraison = $this->livraisonService->index();
        return response()->json($livraison,200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LivraisonRequest $request)
    {
        $livraison = $this->livraisonService->store($request->validated());
        return response()->json($livraison,201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $livraison = $this->livraisonService->show($id);
        return response()->json($livraison,200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LivraisonRequest $request, string $id)
    {
        $livraison = $this->livraisonService->update($id, $request->validated());
        return response()->json([
            "message" => "livraison modifier",
            "livraison" => $livraison,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $livraison = $this->livraisonService->destroy($id);
        return response()->json("livraison supprimer",204);
    }
}
