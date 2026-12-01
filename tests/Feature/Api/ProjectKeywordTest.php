<?php

use App\Models\Project;

it('requires authentication', function () {
	$project = Project::factory()->create();
	$this->patchJson("/api/dashboard/projects/{$project->uuid}/keywords", ['keywords' => []])
		->assertUnauthorized();
});

it('updates keywords, dropping blanks', function () {
	asAdmin();
	$project = Project::factory()->create();
	$this->patchJson("/api/dashboard/projects/{$project->uuid}/keywords", [
		'keywords' => [' Flächeneffizienz ', '', null, 'Loggia als Schwelle', ''],
	])->assertNoContent();
	expect($project->fresh()->keywords)->toBe(['Flächeneffizienz', 'Loggia als Schwelle']);
});

it('clears keywords', function () {
	asAdmin();
	$project = Project::factory()->create(['keywords' => ['Alt']]);
	$this->patchJson("/api/dashboard/projects/{$project->uuid}/keywords", [
		'keywords' => ['', '', '', '', ''],
	])->assertNoContent();
	expect($project->fresh()->keywords)->toBeNull();
});

it('rejects more than five keywords', function () {
	asAdmin();
	$project = Project::factory()->create();
	$this->patchJson("/api/dashboard/projects/{$project->uuid}/keywords", [
		'keywords' => ['a', 'b', 'c', 'd', 'e', 'f'],
	])->assertUnprocessable();
});

it('forbids viewers from updating keywords', function () {
	asViewer();
	$project = Project::factory()->create();
	$this->patchJson("/api/dashboard/projects/{$project->uuid}/keywords", [
		'keywords' => ['a'],
	])->assertForbidden();
});

it('lists distinct keywords across projects', function () {
	asViewer();
	Project::factory()->create(['keywords' => ['Wohnen', 'Holzbau']]);
	Project::factory()->create(['keywords' => ['Holzbau', 'Atelier']]);
	Project::factory()->create();
	$this->getJson('/api/dashboard/projects/keywords')
		->assertOk()
		->assertExactJson(['data' => ['Atelier', 'Holzbau', 'Wohnen']]);
});

it('includes keywords in the project resource', function () {
	asAdmin();
	$project = Project::factory()->create(['keywords' => ['Wohnen']]);
	$this->getJson("/api/dashboard/projects/{$project->uuid}")
		->assertOk()
		->assertJsonPath('data.keywords', ['Wohnen']);
});
