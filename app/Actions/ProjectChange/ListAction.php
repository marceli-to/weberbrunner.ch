<?php

namespace App\Actions\ProjectChange;

use App\Actions\ProjectChange\DescribeAction as DescribeProjectChangeAction;
use App\Models\Project;
use Spatie\Activitylog\Models\Activity;

class ListAction
{
	private const CHUNK = 200;

	private const MAX_SCANNED = 2000;

	public function execute(array $filters, int $limit = 50): array
	{
		$describe = new DescribeProjectChangeAction;
		$entries = collect();
		$before = $filters['before'] ?? null;
		$scanned = 0;
		$exhausted = false;

		while ($entries->count() < $limit && $scanned < self::MAX_SCANNED) {
			$activities = $this->query($filters, $before)->limit(self::CHUNK)->get();
			$scanned += $activities->count();

			if ($activities->isEmpty()) {
				$exhausted = true;
				break;
			}

			foreach ($activities as $activity) {
				$before = $activity->id;
				$lines = $describe->execute($activity);

				if ($lines) {
					$entries->push(['activity' => $activity, 'lines' => $lines]);
				}

				if ($entries->count() >= $limit) {
					break;
				}
			}

			if ($activities->count() < self::CHUNK && $entries->count() < $limit) {
				$exhausted = true;
				break;
			}
		}

		$projects = Project::withTrashed()
			->whereIn('id', $entries->pluck('activity.project_id')->unique())
			->get()
			->keyBy('id');

		return [
			'data' => $entries->map(function ($entry) use ($projects) {
				$activity = $entry['activity'];
				$project = $projects->get($activity->project_id);

				return [
					'id' => $activity->id,
					'created_at' => $activity->created_at->toIso8601String(),
					'causer' => $activity->causer ? [
						'id' => $activity->causer->id,
						'name' => trim("{$activity->causer->firstname} {$activity->causer->name}"),
					] : null,
					'project' => $project ? [
						'uuid' => $project->uuid,
						'title' => $project->full_title,
						'publish' => $project->publish,
						'deleted' => $project->trashed(),
					] : null,
					'lines' => $entry['lines'],
				];
			})->values(),
			'next' => $exhausted ? null : $before,
		];
	}

	private function query(array $filters, ?int $before)
	{
		return Activity::query()
			->with('causer', 'subject')
			->whereNotNull('project_id')
			->whereNotNull('causer_id')
			->when($before, fn ($query) => $query->where('id', '<', $before))
			->when($filters['project'] ?? null, fn ($query, $uuid) => $query->whereIn('project_id', Project::withTrashed()->where('uuid', $uuid)->select('id')))
			->when($filters['causer'] ?? null, fn ($query, $id) => $query->where('causer_id', $id))
			->when($filters['published'] ?? false, fn ($query) => $query->whereIn('project_id', Project::where('publish', true)->select('id')))
			->orderByDesc('id');
	}
}
