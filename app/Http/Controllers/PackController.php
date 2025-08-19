<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackRequest;
use App\Services\PackService;
use Illuminate\Http\Request;

class PackController extends Controller
{
    protected $packService;
    /**
     * Display a listing of the resource.
     */
    public function __construct(){
         $this->packService = new PackService();
    }
    public function index()
    {
        $pack = $this->packService->index();
        return response()->json($pack, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PackRequest $request)
    {
        $pack = $this->packService->store($request->validated());
        return response()->json($pack, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $pack = $this->packService->show($id);
        return response()->json($pack, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $pack = $this->packService->update($id, $request->validated());
        return response()->json([
            "message" => "Pack modifié",
            "pack" => $pack,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $pack = $this->packService->destroy($id);
        return response()->json("pack supprimé", 204);
    }
}
