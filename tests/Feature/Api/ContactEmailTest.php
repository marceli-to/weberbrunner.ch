<?php

use App\Models\Contact;
use App\Models\Location;

function contactPayload(array $overrides = []): array
{
	return array_merge([
		'company_name' => 'weberbrunner architekten ag',
		'address' => 'Hohlstrasse 1, Zürich',
		'email' => 'info@example.com',
	], $overrides);
}

it('stores additional emails', function () {
	asAdmin();
	$contact = Contact::factory()->for(Location::factory())->create();
	$this->putJson("/api/dashboard/contacts/{$contact->uuid}", contactPayload([
		'additional_emails' => ['jobs@example.com', 'pr@example.com'],
	]))->assertOk();
	expect($contact->fresh()->additional_emails)->toBe(['jobs@example.com', 'pr@example.com']);
});

it('rejects invalid additional emails', function () {
	asAdmin();
	$contact = Contact::factory()->for(Location::factory())->create();
	$this->putJson("/api/dashboard/contacts/{$contact->uuid}", contactPayload([
		'additional_emails' => ['jobs@example.com', 'not-an-email'],
	]))->assertUnprocessable()
		->assertJsonValidationErrors(['additional_emails.1']);
});

it('includes additional emails in the resource', function () {
	asAdmin();
	$contact = Contact::factory()->for(Location::factory())->create([
		'additional_emails' => ['pr@example.com'],
	]);
	$this->getJson("/api/dashboard/contacts/{$contact->uuid}")
		->assertOk()
		->assertJsonPath('data.additional_emails', ['pr@example.com']);
});
