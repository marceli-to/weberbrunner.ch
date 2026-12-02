<?php

namespace App\Http\Requests\ProjectChange;

use Illuminate\Foundation\Http\FormRequest;

class ListProjectChangesRequest extends FormRequest
{
	public function authorize(): bool
	{
		return $this->user()->isAdmin() || $this->user()->isEditor();
	}

	public function rules(): array
	{
		return [
			'before' => 'nullable|integer',
			'project' => 'nullable|uuid',
			'causer' => 'nullable|integer',
			'published' => 'nullable|boolean',
		];
	}
}
