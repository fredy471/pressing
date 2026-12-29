<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreClothesTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
          
            'name' => 'required|string|max:255|unique:clothes_types,name',
            'category' => 'required|string|max:20',
        ];
    }

    public function messages()
    {
        return [
            'name' => 'veuillez saisir un nom',
            'category' => 'veuillez saisir la categorie',
            'name.unique' => 'ce type de vetemeent existe déjà',
        ];
    }
}
