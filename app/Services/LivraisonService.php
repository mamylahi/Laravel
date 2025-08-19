<?php

namespace App\Services;

use App\Models\Livraison;

class LivraisonService
{
    public function index()
    {
        $livraison = Livraison::all();
        return $livraison;
    }
    public function store(array $request)
    {

        $livraison = Livraison::create($request);
        return $livraison;
    }


    public function show(string $id)
    {
        return Livraison::find($id);
    }


    public function update(array $request, string $id)
    {
        $livraison = $this->show($id);
        $livraison->update($request);
        return $livraison;
    }


    public function destroy(int $id)
    {
        Livraison::destroy($id);
    }


}
