<?php

use App\Mail\ProjectChangesSummary;
use App\Models\Project;
use Illuminate\Support\Facades\Mail;

it('sends a weekly summary of project changes to the configured recipients', function () {
	Mail::fake();
	config(['project_changes.summary_recipients' => ['a@example.com', 'b@example.com']]);
	asEditor();
	$project = Project::factory()->create(['title' => 'Alt', 'publish' => true]);

	$this->travel(-2)->days();
	$this->putJson("/api/dashboard/projects/{$project->uuid}", ['title' => 'Neu', 'number' => $project->number])->assertOk();
	$this->travelBack();

	$this->artisan('project-changes:send-summary')->assertSuccessful();

	Mail::assertSent(ProjectChangesSummary::class, function ($mail) {
		$line = collect($mail->projects[0]['lines'])->firstWhere('label', 'Projektname');

		return $mail->hasTo('a@example.com')
			&& $mail->hasTo('b@example.com')
			&& $line['text'] === 'Alt → Neu';
	});
});

it('renders the summary', function () {
	asEditor();
	$project = Project::factory()->create(['title' => 'Alt']);

	$this->travel(-2)->days();
	$this->putJson("/api/dashboard/projects/{$project->uuid}", ['title' => 'Neu', 'number' => $project->number])->assertOk();
	$this->travelBack();

	$to = now()->startOfDay();
	$projects = (new App\Actions\ProjectChange\SummaryAction)->execute($to->copy()->subDays(7), $to);

	expect((new ProjectChangesSummary($projects, $to->copy()->subDays(7), $to))->render())
		->toContain('Neu')
		->toContain('Alt → Neu');
});

it('sends nothing without changes or without a recipient', function () {
	Mail::fake();

	config(['project_changes.summary_recipients' => ['a@example.com']]);
	$this->artisan('project-changes:send-summary')->assertSuccessful();

	config(['project_changes.summary_recipients' => []]);
	asEditor();
	$project = Project::factory()->create();
	$this->travel(-1)->days();
	$this->putJson("/api/dashboard/projects/{$project->uuid}", ['title' => 'Neu', 'number' => $project->number])->assertOk();
	$this->travelBack();
	$this->artisan('project-changes:send-summary')->assertSuccessful();

	Mail::assertNothingSent();
});
