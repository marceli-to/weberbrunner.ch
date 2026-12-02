<?php

namespace App\Actions\ProjectMasterdata;

use App\Actions\ProjectChange\LogAction as LogProjectChangeAction;
use App\Models\Masterdata;
use App\Models\MasterdataProject;
use App\Models\Project;

class DestroyAction
{
	public function execute(Project $project, Masterdata $masterdata): void
	{
		$query = MasterdataProject::where('project_id', $project->id)
			->where('masterdata_id', $masterdata->id);

		$wasVisible = (bool) $query->value('publish');
		$query->update(['publish' => false]);

		(new LogProjectChangeAction)->execute($project, 'masterdata_visibility', [$masterdata->title => $wasVisible], [$masterdata->title => false]);
	}
}
