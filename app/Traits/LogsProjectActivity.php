<?php

namespace App\Traits;

use App\Models\Block;
use App\Models\BlockLink;
use App\Models\Media;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Contracts\Activity;

trait LogsProjectActivity
{
	public function tapActivity(Activity $activity, string $eventName): void
	{
		if ($projectId = static::activityProjectId($this)) {
			$activity->project_id = $projectId;
		}
	}

	protected static function activityProjectId(?Model $model): ?int
	{
		return match (true) {
			$model instanceof Project => $model->id,
			$model instanceof Block => $model->blockable_type === Project::class ? $model->blockable_id : null,
			$model instanceof BlockLink => static::activityProjectId(Block::find($model->block_id)),
			$model instanceof Media => match ($model->mediable_type) {
				Project::class => $model->mediable_id,
				Block::class => static::activityProjectId(Block::find($model->mediable_id)),
				default => null,
			},
			default => null,
		};
	}
}
