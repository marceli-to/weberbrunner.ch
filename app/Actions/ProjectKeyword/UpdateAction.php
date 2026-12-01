<?php

namespace App\Actions\ProjectKeyword;

use App\Models\Project;

class UpdateAction
{
	public function execute(Project $project, array $keywords): void
	{
		$keywords = collect($keywords)
			->map(fn ($keyword) => trim((string) $keyword))
			->filter()
			->values()
			->all();

		$project->update(['keywords' => $keywords ?: null]);
	}
}
