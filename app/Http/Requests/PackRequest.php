<?php

// Mise à jour du PackRequest pour gérer le nouveau format Angular
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'nom' => 'required|string|min:3|max:255',
            'description' => 'nullable|string|max:1000',
            'prix' => 'required|numeric|min:0.01',
            'prix_original' => 'required|numeric|min:0.01',

            // Validation pour les produits avec le nouveau format Angular
            'produits' => 'nullable|array|min:1',
            'produits.*.id' => 'required|integer|exists:produits,id',
            'produits.*.quantite' => 'required|integer|min:1|max:999',
        ];

        // Règles pour l'image selon la méthode
        if ($this->isMethod('POST')) {
            $rules['image'] = 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120';
        } elseif ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['image'] = 'sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:5120';
        }

        return $rules;
    }

    /**
     * Préparer les données pour la validation
     */
    protected function prepareForValidation()
    {
        // Si les produits sont envoyés sous forme de chaîne JSON, les décoder
        if ($this->has('produits') && is_string($this->produits)) {
            $this->merge([
                'produits' => json_decode($this->produits, true)
            ]);
        }

        // Si les produits sont envoyés sous le format Angular (produits[0][id], produits[0][quantite])
        $produits = [];
        foreach ($this->all() as $key => $value) {
            if (preg_match('/^produits\[(\d+)\]\[(id|quantite)\]$/', $key, $matches)) {
                $index = $matches[1];
                $field = $matches[2];
                $produits[$index][$field] = $value;
            }
        }

        if (!empty($produits)) {
            // Réorganiser les produits en tableau indexé
            $produitsArray = array_values($produits);
            $this->merge(['produits' => $produitsArray]);
        }
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du pack est obligatoire.',
            'nom.min' => 'Le nom du pack doit contenir au moins 3 caractères.',
            'nom.max' => 'Le nom du pack ne peut pas dépasser 255 caractères.',

            'prix.required' => 'Le prix est obligatoire.',
            'prix.numeric' => 'Le prix doit être un nombre.',
            'prix.min' => 'Le prix doit être supérieur à 0.',

            'prix_original.required' => 'Le prix original est obligatoire.',
            'prix_original.numeric' => 'Le prix original doit être un nombre.',
            'prix_original.min' => 'Le prix original doit être supérieur à 0.',

            'image.required' => 'L\'image est obligatoire.',
            'image.image' => 'Le fichier doit être une image.',
            'image.mimes' => 'L\'image doit être au format JPEG, PNG, JPG, GIF ou WebP.',
            'image.max' => 'L\'image ne doit pas dépasser 5 Mo.',

            'description.max' => 'La description ne peut pas dépasser 1000 caractères.',

            'produits.array' => 'Les produits doivent être fournis sous forme de liste.',
            'produits.min' => 'Au moins un produit doit être sélectionné.',
            'produits.*.id.required' => 'L\'ID du produit est obligatoire.',
            'produits.*.id.integer' => 'L\'ID du produit doit être un nombre entier.',
            'produits.*.id.exists' => 'Un ou plusieurs produits sélectionnés n\'existent pas.',
            'produits.*.quantite.required' => 'La quantité est obligatoire pour chaque produit.',
            'produits.*.quantite.integer' => 'La quantité doit être un nombre entier.',
            'produits.*.quantite.min' => 'La quantité doit être au minimum de 1.',
            'produits.*.quantite.max' => 'La quantité ne peut pas dépasser 999.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        // Validation métier supplémentaire
        if ($this->filled(['prix', 'prix_original'])) {
            if ((float)$this->prix > (float)$this->prix_original) {
                $validator->errors()->add('prix', 'Le prix de vente ne peut pas être supérieur au prix original.');
            }
        }

        // Vérifier les doublons de produits
        if ($this->filled('produits')) {
            $productIds = collect($this->produits)->pluck('id');
            if ($productIds->count() !== $productIds->unique()->count()) {
                $validator->errors()->add('produits', 'Un produit ne peut pas être ajouté plusieurs fois dans le même pack.');
            }
        }

        parent::failedValidation($validator);
    }

    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // Traitement de l'image si elle est présente
        if ($this->hasFile('image')) {
            $image = $this->file('image');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $imagePath = $image->storeAs('packs', $imageName, 'public');
            $validated['image'] = '/storage/' . $imagePath;
        }

        return $validated;
    }
}
