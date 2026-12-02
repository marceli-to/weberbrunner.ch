<?php

namespace App\Actions\ProjectChange;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class ListPeopleAction
{
	public function execute()
	{
		return User::withTrashed()
			->whereIn('id', Activity::whereNotNull('project_id')->where('causer_type', User::class)->select('causer_id'))
			->orderBy('firstname')
			->orderBy('name')
			->get()
			->map(fn ($user) => ['id' => $user->id, 'name' => trim("{$user->firstname} {$user->name}")])
			->values();
	}
}
