<?php

namespace App\Http\Controllers;
use App\Http\Requests\PromotionRequest;
use App\Models\Promotion;
use App\Services\PromotionService;

use Illuminate\Http\Request;

class PromotionController extends Controller
{
    protected $promotionService;
    /**
     * Display a listing of the resource.
     */
    public function __construct(){
         $this->promotionService = new PromotionService();
    }
    public function index()
    {
        $promotion = $this->promotionService->index();
        return response()->json($promotion , 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PromotionRequest $request)
    {
        $promotion = $this->promotionService->store($request->validated());
        return response()->json($promotion , 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $promotion = $this->promotionService->show($id);
        return response()->json($promotion , 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PromotionRequest $request, string $id)
    {
        $promotion = $this->promotionService->update($id, $request->validated());
        return response()->json([
            "message" => "promotion modifiée",
            "promotion" => $promotion ,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $promotion = $this->promotionService->destroy($id);
        return response()->json("promotion supprimée", 204);
    }
}
