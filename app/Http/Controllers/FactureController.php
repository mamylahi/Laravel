<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Services\FactureService;
use Illuminate\Http\Request;

class FactureController extends Controller
{
    protected $factureService;
    /**
     * Display a listing of the resource.
     */
    public function __construct(){
         $this->factureService = new FactureService();
    }
    public function index()
    {
        $facture = $this->factureService->index();
        return response()->json($facture,200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FactureRequest $request)
    {
        $facture = $this->factureService->store($request->validated());
        return response()->json($facture,201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $facture = $this->factureService->show($id);
        return response()->json($facture,200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(FactureRequest $request, string $id)
    {
        $facture = $this->factureService->update($id, $request->validated());
        return response()->json([
            "message" => "facture modifiée",
            "facture" => $facture
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $facture = $this->factureService->destroy($id);
        return response()->json("facture supprimée",204);
    }
}
