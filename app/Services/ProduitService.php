<?php

namespace App\Services;

use App\Models\Produit;

class ProduitService
{
public function index()
{
    $produit = Produit::all();
    return $produit;
}
    public function store(array $request)
    {

        $produit = Produit::create($request);
        return $produit;
    }


    public function show(string $id)
    {
        return Produit::find($id);
    }


    public function update(array $request, string $id)
    {
        $produit = $this->show($id);
        $produit->update($request);
        return $produit;
    }


    public function destroy(int $id)
    {
        Produit::destroy($id);
    }



}
