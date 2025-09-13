<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommandeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Vérifier si c'est une commande de panier ou une commande simple
        if ($this->has('articles')) {
            // Validation pour panier (plusieurs articles)
            return [
                'articles' => 'required|array|min:1',
                'articles.*.produit_id' => 'required|integer|exists:produits,id',
                'articles.*.quantite' => 'required|integer|min:1|max:99',
                'mode_paiement' => 'required|string|in:especes,carte,mobile_money,virement'
            ];
        }

        // Validation pour commande simple (un seul produit)
        return [
            'produit_id' => 'required|integer|exists:produits,id',
            'user_id' => 'sometimes|integer|exists:users,id',
            'statut' => 'sometimes|string|in:en_attente,confirmee,en_preparation,prete,livree,annulee',
            'total' => 'sometimes|numeric|min:0',
            'mode_paiement' => 'required|string|in:especes,carte,mobile_money,virement',
            'quantite' => 'sometimes|integer|min:1|max:99'
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            // Messages pour panier
            'articles.required' => 'Le panier ne peut pas être vide.',
            'articles.min' => 'Le panier doit contenir au moins un article.',
            'articles.*.produit_id.required' => 'L\'ID du produit est requis.',
            'articles.*.produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'articles.*.produit_id.exists' => 'Le produit sélectionné n\'existe pas.',
            'articles.*.quantite.required' => 'La quantité est requise.',
            'articles.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'articles.*.quantite.min' => 'La quantité doit être d\'au moins 1.',
            'articles.*.quantite.max' => 'La quantité ne peut pas dépasser 99.',

            // Messages pour commande simple
            'produit_id.required' => 'L\'ID du produit est requis.',
            'produit_id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'produit_id.exists' => 'Le produit sélectionné n\'existe pas.',
            'user_id.integer' => 'L\'ID utilisateur doit être un nombre entier.',
            'user_id.exists' => 'L\'utilisateur sélectionné n\'existe pas.',

            // Messages communs
            'mode_paiement.required' => 'Le mode de paiement est requis.',
            'mode_paiement.in' => 'Le mode de paiement doit être : espèces, carte, mobile money ou virement.',
            'total.numeric' => 'Le total doit être un nombre.',
            'total.min' => 'Le total ne peut pas être négatif.',
            'quantite.integer' => 'La quantité doit être un nombre entier.',
            'quantite.min' => 'La quantité doit être d\'au moins 1.',
            'quantite.max' => 'La quantité ne peut pas dépasser 99.',
        ];
    }
}
