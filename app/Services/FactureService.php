<?php

namespace App\Services;

use App\Models\Facture;

class FactureService
{
    public function index()
    {
        $facture = Facture::all();
        return $facture;
    }
    public function store(array $request)
    {

        $facture = Facture::create($request);
        return $facture;
    }


    public function show(string $id)
    {
        return Facture::find($id);
    }


    public function update(array $request, string $id)
    {
        $facture = $this->show($id);
        $facture->update($request);
        return $facture;
    }


    public function destroy(int $id)
    {
        Facture::destroy($id);
    }


}
