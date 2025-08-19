<?php

namespace App\Services;

use App\Models\Message;

class MessageService
{
    public function index()
    {
        $message = Message::all();
        return $message;
    }
    public function store(array $request)
    {

        $message = Message::create($request);
        return $message;
    }


    public function show(string $id)
    {
        return Message::find($id);
    }


    public function update(array $request, string $id)
    {
        $message = $this->show($id);
        $message->update($request);
        return $message;
    }


    public function destroy(int $id)
    {
        Message::destroy($id);
    }


}
