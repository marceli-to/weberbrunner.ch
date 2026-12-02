<?php

namespace App\Actions\ProjectChange;

use App\Actions\ProjectChange\LogAction as LogProjectChangeAction;
use App\Models\Project;

class SyncRelationAction
{
	public function execute(Project $project, string $relation, array $ids): void
	{
		$old = $project->{$relation}()->orderBy('sort_order')->pluck('title')->all();
		$project->{$relation}()->sync($ids);
		$new = $project->{$relation}()->orderBy('sort_order')->pluck('title')->all();

		(new LogProjectChangeAction)->execute($project, $relation, [$relation => $old], [$relation => $new]);
	}
}
