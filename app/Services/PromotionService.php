<?php

namespace App\Services;

use App\Models\Promotion;

class PromotionService
{
    public function index()
    {
        $promotion = Promotion::all();
        return $promotion;
    }
    public function store(array $request)
    {

        $promotion = Promotion::create($request);
        return $promotion;
    }


    public function show(string $id)
    {
        return Promotion::find($id);
    }


    public function update(array $request, string $id)
    {
        $promotion = $this->show($id);
        $promotion->update($request);
        return $promotion;
    }


    public function destroy(int $id)
    {
        Promotion::destroy($id);
    }


}
