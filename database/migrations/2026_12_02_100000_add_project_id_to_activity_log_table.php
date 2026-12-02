<?php

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		Schema::table('activity_log', function (Blueprint $table) {
			$table->unsignedBigInteger('project_id')->nullable()->after('subject_id')->index();
		});

		DB::table('activity_log')
			->where('subject_type', Project::class)
			->update(['project_id' => DB::raw('subject_id')]);

		$blockProjects = DB::table('blocks')
			->where('blockable_type', Project::class)
			->pluck('blockable_id', 'id');

		$mediaProjects = DB::table('media')
			->whereIn('mediable_type', [Project::class, 'App\Models\Block'])
			->get(['id', 'mediable_type', 'mediable_id'])
			->mapWithKeys(fn ($media) => [
				$media->id => $media->mediable_type === Project::class
					? $media->mediable_id
					: ($blockProjects[$media->mediable_id] ?? null),
			]);

		DB::table('activity_log')
			->where('subject_type', 'App\Models\Media')
			->select('id', 'subject_id', 'properties')
			->orderBy('id')
			->chunk(500, function ($rows) use ($mediaProjects, $blockProjects) {
				foreach ($rows as $row) {
					$properties = json_decode($row->properties ?? '', true) ?? [];
					$values = $properties['attributes'] ?? $properties['old'] ?? [];
					$type = $values['mediable_type'] ?? null;
					$id = $values['mediable_id'] ?? null;

					$projectId = match (true) {
						$type === Project::class => $id,
						$type === 'App\Models\Block' => $blockProjects[$id] ?? null,
						default => $mediaProjects[$row->subject_id] ?? null,
					};

					if ($projectId) {
						DB::table('activity_log')->where('id', $row->id)->update(['project_id' => $projectId]);
					}
				}
			});
	}

	public function down(): void
	{
		Schema::table('activity_log', function (Blueprint $table) {
			$table->dropIndex(['project_id']);
			$table->dropColumn('project_id');
		});
	}
};
