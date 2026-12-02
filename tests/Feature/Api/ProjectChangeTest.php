<?php

use App\Models\Block;
use App\Models\Masterdata;
use App\Models\MasterdataGroup;
use App\Models\Media;
use App\Models\Project;
use App\Models\Status;
use Spatie\Activitylog\Models\Activity;

function changeLabels(array $response): array
{
	return collect($response['data'])->pluck('lines')->flatten(1)->pluck('label')->all();
}

it('forbids viewers', function () {
	asViewer();
	$this->getJson('/api/dashboard/project-changes')->assertForbidden();
});

it('lists project field changes with readable labels', function () {
	$editor = asEditor();
	$project = Project::factory()->create(['title' => 'Alt', 'publish' => true]);

	$this->putJson("/api/dashboard/projects/{$project->uuid}", [
		'title' => 'Neu',
		'number' => $project->number,
	])->assertOk();

	$response = $this->getJson('/api/dashboard/project-changes')->assertOk()->json();
	$line = collect($response['data'][0]['lines'])->firstWhere('label', 'Projektname');

	expect($response['data'][0]['causer']['id'])->toBe($editor->id)
		->and($response['data'][0]['project']['uuid'])->toBe((string) $project->uuid)
		->and($line['old'])->toBe('Alt')
		->and($line['new'])->toBe('Neu');
});

it('does not log sort order changes on projects', function () {
	asAdmin();
	$project = Project::factory()->create();
	$before = Activity::count();

	$project->update(['sort_order' => 99]);

	expect(Activity::count())->toBe($before);
});

it('logs status changes by name', function () {
	asEditor();
	$project = Project::factory()->create();
	$status = Status::factory()->create(['title' => 'realisiert']);

	$this->patchJson("/api/dashboard/projects/{$project->uuid}/statuses", ['statuses' => [$status->id]])
		->assertNoContent();

	$response = $this->getJson("/api/dashboard/project-changes?project={$project->uuid}")->json();
	$line = collect($response['data'][0]['lines'])->firstWhere('label', 'Status');

	expect($line['old'])->toBeNull()->and($line['new'])->toBe('realisiert');
});

it('logs masterdata value changes', function () {
	asEditor();
	$project = Project::factory()->create();
	$group = MasterdataGroup::create(['title' => 'Allgemein']);
	$masterdata = Masterdata::create(['title' => 'Bauherrschaft', 'masterdata_group_id' => $group->id]);

	$this->patchJson("/api/dashboard/projects/{$project->uuid}/masterdata", [
		'entries' => [['uuid' => $masterdata->uuid, 'value' => 'Stadt Zürich']],
	])->assertNoContent();

	$response = $this->getJson("/api/dashboard/project-changes?project={$project->uuid}")->json();

	expect(changeLabels($response))->toContain('Stammdaten: Bauherrschaft');
});

it('links media and block changes to the project', function () {
	asEditor();
	$project = Project::factory()->create();
	$media = Media::factory()->for($project, 'mediable')->create(['mime_type' => 'image/jpeg']);
	$block = Block::factory()->create(['blockable_id' => $project->id, 'type' => 'text']);
	$block->update(['content' => '<p>Neu</p>']);

	expect(Activity::where('subject_type', Media::class)->where('subject_id', $media->id)->value('project_id'))->toBe($project->id)
		->and(Activity::where('subject_type', Block::class)->where('subject_id', $block->id)->pluck('project_id')->unique()->all())->toBe([$project->id]);

	$labels = changeLabels($this->getJson("/api/dashboard/project-changes?project={$project->uuid}")->json());

	expect($labels)->toContain('Bild hinzugefügt', 'Text-Block hinzugefügt', 'Text-Block: Inhalt');
});

it('filters to published projects', function () {
	asEditor();
	$published = Project::factory()->create(['publish' => true]);
	$draft = Project::factory()->create(['publish' => false]);
	$published->update(['title' => 'Publiziert geändert']);
	$draft->update(['title' => 'Entwurf geändert']);

	$uuids = collect($this->getJson('/api/dashboard/project-changes?published=1')->json('data'))->pluck('project.uuid')->unique()->all();

	expect($uuids)->toBe([(string) $published->uuid]);
});

it('pages with a before cursor', function () {
	asEditor();
	$project = Project::factory()->create();
	foreach (range(1, 60) as $i) {
		$project->update(['title' => "Titel {$i}"]);
	}

	$first = $this->getJson('/api/dashboard/project-changes')->json();
	$second = $this->getJson("/api/dashboard/project-changes?before={$first['next']}")->json();

	expect($first['data'])->toHaveCount(50)
		->and($first['next'])->not->toBeNull()
		->and($second['data'][0]['id'])->toBeLessThan(collect($first['data'])->last()['id'])
		->and($second['next'])->toBeNull();
});
