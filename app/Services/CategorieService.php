<?php

namespace App\Services;

use App\Models\Categorie;
use Illuminate\Http\Request;

class CategorieService
{
    /**
     * Create a new class instance.
     */
    public function index()
    {
        $categorie = Categorie::all();
        return $categorie;
    }


    public function store(array $request)
    {

        $categorie = Categorie::create($request);
        return $categorie;
    }


    public function show(string $id)
    {
        return Categorie::find($id);
    }


    public function update(array $request, string $id)
    {
        $teacher = $this->show($id);
        $teacher->update($request);
        return $teacher;
    }


    public function destroy(int $id)
    {
        Categorie::destroy($id);
    }
}
