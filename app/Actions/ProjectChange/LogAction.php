<?php

namespace App\Actions\ProjectChange;

use App\Models\Project;

class LogAction
{
	public function execute(Project $project, string $area, array $old, array $new): void
	{
		if ($old === $new) {
			return;
		}

		activity()
			->performedOn($project)
			->event('updated')
			->withProperties(['old' => $old, 'attributes' => $new])
			->tap(fn ($activity) => $activity->project_id = $project->id)
			->log($area);
	}
}
