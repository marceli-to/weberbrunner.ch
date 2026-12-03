<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProjectChangesSummary extends Mailable
{
	use Queueable, SerializesModels;

	public function __construct(
		public array $projects,
		public CarbonInterface $periodStart,
		public CarbonInterface $periodEnd,
	) {}

	public function envelope(): Envelope
	{
		return new Envelope(
			subject: 'Änderungen an Projekten, ' . $this->period(),
		);
	}

	public function content(): Content
	{
		return new Content(
			view: 'mail.project-changes-summary',
			with: [
				'period' => $this->period(),
				'url' => url('/dashboard/aenderungen'),
			],
		);
	}

	private function period(): string
	{
		$timezone = config('project_changes.summary_timezone');

		return $this->periodStart->copy()->setTimezone($timezone)->format('d.m.Y')
			. '–'
			. $this->periodEnd->copy()->setTimezone($timezone)->subSecond()->format('d.m.Y');
	}
}
