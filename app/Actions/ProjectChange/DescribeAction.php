<?php

namespace App\Actions\ProjectChange;

use App\Models\Block;
use App\Models\BlockLink;
use App\Models\Location;
use App\Models\Media;
use App\Models\Project;
use App\Support\FileName;
use Spatie\Activitylog\Models\Activity;

class DescribeAction
{
	private const PROJECT_FIELDS = [
		'title' => 'Projektname',
		'number' => 'Nr.',
		'city' => 'Ort',
		'priority' => 'Priorität',
		'location_id' => 'Standort',
		'keywords' => 'Schlagworte',
		'short_description' => 'Text Zum Projekt',
		'description' => 'Erläuterung Projekt',
		'meta_description' => 'Meta Description',
	];

	private const LONG_FIELDS = ['short_description', 'description', 'meta_description', 'content'];

	private const BLOCK_TYPES = [
		'text' => 'Text',
		'slider' => 'Slider',
		'image' => 'Bild',
		'links' => 'Link',
		'fixed-slider' => 'Slider (fix)',
	];

	private const AREAS = [
		'statuses' => 'Status',
		'categories' => 'Kategorien',
	];

	public function execute(Activity $activity): array
	{
		$old = $activity->properties['old'] ?? [];
		$new = $activity->properties['attributes'] ?? [];

		return match ($activity->subject_type) {
			Project::class => $this->project($activity, $old, $new),
			Media::class => $this->media($activity, $old, $new),
			Block::class => $this->block($activity, $old, $new),
			BlockLink::class => $this->link($activity, $old, $new),
			default => [],
		};
	}

	private function project(Activity $activity, array $old, array $new): array
	{
		if (isset(self::AREAS[$activity->description])) {
			$key = $activity->description;

			return [$this->line(self::AREAS[$key], $this->list($old[$key] ?? []), $this->list($new[$key] ?? []))];
		}

		if ($activity->description === 'masterdata') {
			return collect($new)
				->map(fn ($value, $title) => $this->line("Stammdaten: {$title}", $old[$title] ?? null, $value))
				->values()
				->all();
		}

		if ($activity->description === 'masterdata_visibility') {
			return collect($new)
				->map(fn ($visible, $title) => $this->event($visible ? "Stammdaten auf Website angezeigt: {$title}" : "Stammdaten auf Website ausgeblendet: {$title}"))
				->values()
				->all();
		}

		return match ($activity->event) {
			'created' => [$this->event('Projekt erstellt')],
			'deleted' => [$this->event('Projekt gelöscht')],
			'restored' => [$this->event('Projekt wiederhergestellt')],
			default => $this->projectFields($old, $new),
		};
	}

	private function projectFields(array $old, array $new): array
	{
		$lines = [];

		if (array_key_exists('publish', $new)) {
			$lines[] = $this->event($new['publish'] ? 'Publiziert' : 'Nicht mehr publiziert');
		}

		foreach (self::PROJECT_FIELDS as $field => $label) {
			if (!array_key_exists($field, $new)) {
				continue;
			}

			$lines[] = match ($field) {
				'location_id' => $this->line($label, $this->location($old[$field] ?? null), $this->location($new[$field])),
				'keywords' => $this->line($label, $this->list($old[$field] ?? []), $this->list($new[$field] ?? [])),
				default => $this->line($label, $old[$field] ?? null, $new[$field], in_array($field, self::LONG_FIELDS)),
			};
		}

		return $lines;
	}

	private function media(Activity $activity, array $old, array $new): array
	{
		$name = FileName::clean($new['original_name'] ?? $old['original_name'] ?? $activity->subject?->original_name);
		$mime = $new['mime_type'] ?? $old['mime_type'] ?? $activity->subject?->mime_type;
		$noun = str_starts_with((string) $mime, 'image/') ? 'Bild' : 'Datei';

		if ($activity->event === 'created') {
			return [$this->event("{$noun} hinzugefügt", $name)];
		}

		if ($activity->event === 'deleted') {
			return [$this->event("{$noun} entfernt", $name)];
		}

		$lines = [];

		foreach (['caption' => 'Bildlegende', 'alt' => 'Alt-Text', 'credits' => 'Bildcredits'] as $field => $label) {
			if (array_key_exists($field, $new)) {
				$lines[] = $this->line($label, $old[$field] ?? null, $new[$field], context: $name);
			}
		}

		if (array_key_exists('is_teaser', $new) && $new['is_teaser']) {
			$lines[] = $this->event('Teaserbild gesetzt', $name);
		}

		if (array_key_exists('is_og', $new) && $new['is_og']) {
			$lines[] = $this->event('Open Graph Image gesetzt', $name);
		}

		if (array_key_exists('is_download', $new)) {
			$lines[] = $this->event($new['is_download'] ? 'Als Download angeboten' : 'Nicht mehr als Download angeboten', $name);
		}

		if (array_key_exists('publish', $new)) {
			$lines[] = $this->event($new['publish'] ? "{$noun} eingeblendet" : "{$noun} ausgeblendet", $name);
		}

		if (array_key_exists('sort_order', $new)) {
			$lines[] = $this->event('Bilder neu sortiert');
		}

		return $lines;
	}

	private function block(Activity $activity, array $old, array $new): array
	{
		$type = self::BLOCK_TYPES[$new['type'] ?? $old['type'] ?? $activity->subject?->type] ?? null;
		$label = $type ? "{$type}-Block" : 'Block';

		if ($activity->event === 'created') {
			return [$this->event("{$label} hinzugefügt")];
		}

		if ($activity->event === 'deleted') {
			return [$this->event("{$label} entfernt")];
		}

		$lines = [];

		if (array_key_exists('title', $new)) {
			$lines[] = $this->line("{$label}: Titel", $old['title'] ?? null, $new['title']);
		}

		if (array_key_exists('content', $new)) {
			$lines[] = $this->line("{$label}: Inhalt", $old['content'] ?? null, $new['content'], true);
		}

		if (array_key_exists('url', $new)) {
			$lines[] = $this->line("{$label}: URL", $old['url'] ?? null, $new['url']);
		}

		if (array_key_exists('sort_order', $new)) {
			$lines[] = $this->event('Blöcke neu sortiert');
		}

		return $lines;
	}

	private function link(Activity $activity, array $old, array $new): array
	{
		$title = $new['title'] ?? $old['title'] ?? $activity->subject?->title;

		if ($activity->event === 'created') {
			return [$this->event('Link hinzugefügt', $title)];
		}

		if ($activity->event === 'deleted') {
			return [$this->event('Link entfernt', $title)];
		}

		$lines = [];

		if (array_key_exists('title', $new)) {
			$lines[] = $this->line('Link: Titel', $old['title'] ?? null, $new['title']);
		}

		if (array_key_exists('url', $new)) {
			$lines[] = $this->line('Link: URL', $old['url'] ?? null, $new['url']);
		}

		if (array_key_exists('linked_project_id', $new)) {
			$lines[] = $this->line('Link: verlinktes Projekt', $this->projectTitle($old['linked_project_id'] ?? null), $this->projectTitle($new['linked_project_id']));
		}

		if (array_key_exists('publish', $new)) {
			$lines[] = $this->event($new['publish'] ? 'Link eingeblendet' : 'Link ausgeblendet', $title);
		}

		if (array_key_exists('sort_order', $new)) {
			$lines[] = $this->event('Links neu sortiert');
		}

		return $lines;
	}

	private function event(string $label, ?string $value = null): array
	{
		return [
			'kind' => 'event',
			'label' => $label,
			'value' => $value,
		];
	}

	private function line(string $label, mixed $old = null, mixed $new = null, bool $long = false, ?string $context = null): array
	{
		return [
			'kind' => 'change',
			'label' => $label,
			'context' => $context,
			'old' => $this->clean($old),
			'new' => $this->clean($new),
			'long' => $long,
		];
	}

	private function clean(mixed $value): ?string
	{
		if ($value === null || $value === '') {
			return null;
		}

		return is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
	}

	private function list(?array $values): ?string
	{
		return $values ? implode(', ', $values) : null;
	}

	private function location(?int $id): ?string
	{
		return $id ? Location::withTrashed()->find($id)?->title : null;
	}

	private function projectTitle(?int $id): ?string
	{
		return $id ? Project::withTrashed()->find($id)?->title : null;
	}
}
