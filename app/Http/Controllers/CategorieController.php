<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategorieRequest;
use App\Models\Categorie;
use App\Services\CategorieService;
use Illuminate\Http\Request;

class CategorieController extends Controller
{
    protected  $categorieService;
    /**
     * Display a listing of the resource.
     */
    public function __construct(){
        $this->categorieService = new CategorieService();
    }
    public function index()
    {
        $categories = $this->categorieService->index();
        return response()->json($categories,200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategorieRequest $request)
    {
        $categorie = $this->categorieService->store($request->validated());
        return response()->json($categorie,201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $categorie = $this->categorieService->show($id);
        return response()->json($categorie,200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategorieRequest $request, string $id)
    {
        $categorie = $this->categorieService->update( $request->validated(),$id);
        return response()->json([
            "message"=> "categorie modifiée",
            "categorie" => $categorie,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $categorie = $this->categorieService->destroy($id);
        return response()->json("categorie supprimée",204);
    }
}
