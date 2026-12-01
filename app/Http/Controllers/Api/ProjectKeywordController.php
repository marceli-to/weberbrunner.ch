<?php

namespace App\Http\Controllers\Api;

use App\Actions\ProjectKeyword\ListAction as ListProjectKeywordsAction;
use App\Actions\ProjectKeyword\UpdateAction as UpdateProjectKeywordsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectKeyword\UpdateProjectKeywordsRequest;
use App\Models\Project;

class ProjectKeywordController extends Controller
{
	public function index()
	{
		$this->authorize('viewAny', Project::class);

		return response()->json(['data' => (new ListProjectKeywordsAction)->execute()]);
	}

	public function update(UpdateProjectKeywordsRequest $request, Project $project)
	{
		(new UpdateProjectKeywordsAction)->execute($project, $request->validated('keywords'));

		return response()->json(null, 204);
	}
}
