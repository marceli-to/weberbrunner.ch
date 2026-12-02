<?php

namespace App\Http\Controllers\Api;

use App\Actions\ProjectChange\ListAction as ListProjectChangesAction;
use App\Actions\ProjectChange\ListPeopleAction as ListProjectChangePeopleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectChange\ListProjectChangesRequest;

class ProjectChangeController extends Controller
{
	public function index(ListProjectChangesRequest $request)
	{
		return (new ListProjectChangesAction)->execute([
			'before' => $request->integer('before') ?: null,
			'project' => $request->input('project'),
			'causer' => $request->integer('causer') ?: null,
			'published' => $request->boolean('published'),
		], $request->input('project') ? 100 : 50);
	}

	public function people(ListProjectChangesRequest $request)
	{
		return ['data' => (new ListProjectChangePeopleAction)->execute()];
	}
}
