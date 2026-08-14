<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    // route('project') : le modèle déjà résolu par le route model binding sur {project}.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            // "sometimes" : PATCH accepte une mise à jour partielle, un champ absent n'est
            // pas validé mais s'il est présent il doit rester valide.
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }
}
