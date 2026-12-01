<?php

namespace App\Http\Requests\ProjectKeyword;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectKeywordsRequest extends FormRequest
{
	public function authorize(): bool
	{
		return $this->user()->can('update', $this->route('project'));
	}

	public function rules(): array
	{
		return [
			'keywords' => 'present|array|max:5',
			'keywords.*' => 'nullable|string|max:255',
		];
	}

	public function messages(): array
	{
		return [
			'keywords.max' => 'Maximal 5 Schlagworte',
			'keywords.*.max' => 'Bitte überprüfe die Schlagworte',
		];
	}
}
