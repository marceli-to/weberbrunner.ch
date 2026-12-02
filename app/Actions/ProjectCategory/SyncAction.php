<?php

namespace App\Actions\ProjectCategory;

use App\Actions\ProjectChange\SyncRelationAction;
use App\Models\Project;

class SyncAction
{
	public function execute(Project $project, array $categoryIds): void
	{
		(new SyncRelationAction)->execute($project, 'categories', $categoryIds);
	}
}
