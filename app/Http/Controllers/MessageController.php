<?php

namespace App\Http\Controllers;

use App\Http\Requests\MessageRequest;
use App\Services\MessageService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    protected $messageService;
    /**
     * Display a listing of the resource.
     */
    public function __construct(){
         $this->messageService = new MessageService();
    }
    public function index()
    {
        $message = $this->messageService->index();
        return response()->json($message,200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MessageRequest $request)
    {
        $message = $this->messageService->store($request->validated());
        return response()->json($message,201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $message = $this->messageService->show($id);
        return response()->json($message,200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MessageRequest $request, string $id)
    {
        $message = $this->messageService->update($id, $request->validated());
        return response()->json([
            "message" => "Message modifié",
            "message" => $message,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $message = $this->messageService->destroy($id);
        return response()->json("message supprimé",204);
    }
}
