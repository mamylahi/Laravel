<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth('api')->check();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'message' => 'required|string|max:2000',
            'conversation_id' => 'nullable|integer|exists:chat_conversations,id'
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Le message est obligatoire.',
            'message.string' => 'Le message doit être une chaîne de caractères.',
            'message.max' => 'Le message ne doit pas dépasser 2000 caractères.',
            'conversation_id.integer' => 'L\'ID de conversation doit être un entier.',
            'conversation_id.exists' => 'Cette conversation n\'existe pas.'
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Vérifier que l'utilisateur a accès à la conversation si spécifiée
            if ($this->conversation_id) {
                $conversation = \App\Models\ChatConversation::where('id', $this->conversation_id)
                    ->where('user_id', auth('api')->id())
                    ->first();

                if (!$conversation) {
                    $validator->errors()->add('conversation_id', 'Vous n\'avez pas accès à cette conversation.');
                }
            }
        });
    }
}
