<?php

namespace App\Actions\ProjectChange;

use App\Actions\ProjectChange\DescribeAction as DescribeProjectChangeAction;
use App\Models\Project;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class SummaryAction
{
	private const MAX_VALUE_LENGTH = 120;

	public function execute(CarbonInterface $from, CarbonInterface $to): array
	{
		$describe = new DescribeProjectChangeAction;
		$byProject = [];

		$activities = Activity::query()
			->with('causer', 'subject')
			->whereNotNull('project_id')
			->whereNotNull('causer_id')
			->where('created_at', '>=', $from)
			->where('created_at', '<', $to)
			->orderBy('id')
			->get();

		foreach ($activities as $activity) {
			$lines = $describe->execute($activity);

			if (!$lines) {
				continue;
			}

			$entry = &$byProject[$activity->project_id];
			$entry ??= ['people' => [], 'lines' => [], 'last' => null];

			if ($activity->causer) {
				$entry['people'][$activity->causer->id] = trim("{$activity->causer->firstname} {$activity->causer->name}");
			}

			$entry['last'] = $activity->created_at;

			foreach ($lines as $line) {
				$this->merge($entry['lines'], $line);
			}

			unset($entry);
		}

		$projects = Project::withTrashed()->whereIn('id', array_keys($byProject))->get()->keyBy('id');

		return collect($byProject)
			->map(function ($entry, $id) use ($projects) {
				$project = $projects->get($id);
				$lines = array_values(array_filter($entry['lines'], fn ($line) => $line['kind'] === 'event' || $line['old'] !== $line['new']));

				return [
					'title' => $project?->full_title ?? 'Unbekanntes Projekt',
					'uuid' => $project?->uuid,
					'publish' => (bool) $project?->publish,
					'deleted' => (bool) $project?->trashed(),
					'people' => array_values($entry['people']),
					'last' => $entry['last'],
					'lines' => array_map(fn ($line) => $this->format($line), $lines),
				];
			})
			->filter(fn ($project) => $project['lines'])
			->sortBy([['publish', 'desc'], ['title', 'asc']])
			->values()
			->all();
	}

	private function merge(array &$merged, array $line): void
	{
		$key = "{$line['kind']}|{$line['label']}|" . ($line['context'] ?? '');

		if (!isset($merged[$key])) {
			if ($line['kind'] === 'event') {
				$line['values'] = $line['value'] ? [$line['value']] : [];
			}

			$merged[$key] = $line;

			return;
		}

		if ($line['kind'] === 'event') {
			if ($line['value'] && !in_array($line['value'], $merged[$key]['values'])) {
				$merged[$key]['values'][] = $line['value'];
			}

			return;
		}

		$merged[$key]['new'] = $line['new'];
	}

	private function format(array $line): array
	{
		if ($line['kind'] === 'event') {
			return ['label' => $line['label'], 'text' => implode(', ', $line['values'])];
		}

		if ($line['long']) {
			return ['label' => $line['label'], 'text' => 'geändert'];
		}

		$old = $this->plain($line['old']);
		$new = $this->plain($line['new']);
		$text = match (true) {
			$old && $new => "{$old} → {$new}",
			(bool) $new => $new,
			default => "{$old} (entfernt)",
		};

		return ['label' => $line['label'], 'text' => $line['context'] ? "{$line['context']}: {$text}" : $text];
	}

	private function plain(?string $value): ?string
	{
		if ($value === null) {
			return null;
		}

		$text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($value))));

		return $text === '' ? null : Str::limit($text, self::MAX_VALUE_LENGTH);
	}
}
