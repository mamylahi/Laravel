<?php

namespace App\Services;

use App\Models\Commande;

class CommandeService
{
    public function index()
    {
        $commande = Commande::all();
        return $commande;
    }


    public function store(array $request)
    {

        $commande = Commande::create($request);
        return $commande;
    }


    public function show(string $id)
    {
        return Commande::find($id);
    }


    public function update(array $request, string $id)
    {
        $commande = $this->show($id);
        $commande->update($request);
        return $commande;
    }


    public function destroy(int $id)
    {
        Commande::destroy($id);
    }
}
