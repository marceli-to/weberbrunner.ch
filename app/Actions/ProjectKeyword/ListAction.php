<?php

namespace App\Actions\ProjectKeyword;

use App\Models\Project;
use Illuminate\Support\Collection;

class ListAction
{
	public function execute(): Collection
	{
		return Project::whereNotNull('keywords')
			->pluck('keywords')
			->flatten()
			->unique()
			->sort(SORT_NATURAL | SORT_FLAG_CASE)
			->values();
	}
}
