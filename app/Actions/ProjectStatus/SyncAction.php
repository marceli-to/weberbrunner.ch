<?php

namespace App\Actions\ProjectStatus;

use App\Actions\ProjectChange\SyncRelationAction;
use App\Models\Project;

class SyncAction
{
	public function execute(Project $project, array $statusIds): void
	{
		(new SyncRelationAction)->execute($project, 'statuses', $statusIds);
	}
}
