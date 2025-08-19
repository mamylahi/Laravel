<?php

namespace App\Services;

use App\Models\Pack;

class PackService
{
    public function index()
    {
        $pack = Pack::all();
        return $pack;
    }


    public function store(array $request)
    {

        $pack = Pack::create($request);
        return $pack;
    }


    public function show(string $id)
    {
        return Pack::find($id);
    }


    public function update(array $request, string $id)
    {
        $pack = $this->show($id);
        $pack->update($request);
        return $pack;
    }


    public function destroy(int $id)
    {
        Pack::destroy($id);
    }
}
