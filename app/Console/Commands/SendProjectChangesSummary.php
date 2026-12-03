<?php

namespace App\Console\Commands;

use App\Actions\ProjectChange\SummaryAction as ProjectChangeSummaryAction;
use App\Mail\ProjectChangesSummary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendProjectChangesSummary extends Command
{
	protected $signature = 'project-changes:send-summary {--days=7 : Number of past days to include}';

	protected $description = 'Email a summary of the project changes of the past days';

	public function handle(): int
	{
		$recipients = config('project_changes.summary_recipients');

		if (!$recipients) {
			$this->warn('No recipient set (PROJECT_CHANGES_SUMMARY_TO).');

			return self::SUCCESS;
		}

		$to = now(config('project_changes.summary_timezone'))->startOfDay()->utc();
		$from = $to->copy()->subDays((int) $this->option('days'));
		$projects = (new ProjectChangeSummaryAction)->execute($from, $to);

		if (!$projects) {
			$this->info('No project changes, nothing sent.');

			return self::SUCCESS;
		}

		Mail::to($recipients)->send(new ProjectChangesSummary($projects, $from, $to));

		$this->info('Summary of ' . count($projects) . ' project(s) sent to ' . implode(', ', $recipients) . '.');

		return self::SUCCESS;
	}
}
