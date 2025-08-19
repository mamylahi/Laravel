<?php

namespace App\Http\Controllers;

use App\Services\ProduitService;
use Illuminate\Http\Request;

class ProduitController extends Controller
{
    protected  $produitService;
    /**
     * Display a listing of the resource.
     */
    public function __construct( )
    {
         $this->produitService = new ProduitService();
    }
    public function index()
    {
        $produit = $this->produitService->index();
        return response()->json($produit, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nom' => 'required',
            'description' => 'required',
            'prix' => 'required',
            'stock' => 'required',
            'image' => 'required',
            'allergenes' => 'required',
            'categorie_id' => 'required',
        ]);

        $produit = $this->produitService->store($validatedData);
        return response()->json($produit,201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $produit = $this->produitService->show($id);
        return response()->json($produit, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $produit = $this->produitService->update($id, $request->validated());
        return response()->json([
            "message" => "produit modifié",
            "produit" => $produit,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $produit = $this->produitService->destroy($id);
        return response()->json("produit supprimé ",204);
    }
}
