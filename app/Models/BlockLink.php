<?php

namespace App\Models;

use App\Traits\HasPublishScope;
use App\Traits\HasUuid;
use App\Traits\LogsProjectActivity;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BlockLink extends Model
{
	use HasFactory, HasPublishScope, HasUuid, LogsActivity, LogsProjectActivity, Sortable;

	protected $fillable = [
		'block_id',
		'title',
		'url',
		'link_type',
		'linked_project_id',
		'sort_order',
		'publish',
	];

	protected $casts = [
		'publish' => 'boolean',
	];

	public function block(): BelongsTo
	{
		return $this->belongsTo(Block::class);
	}

	public function linkedProject(): BelongsTo
	{
		return $this->belongsTo(Project::class, 'linked_project_id');
	}

	public function getActivitylogOptions(): LogOptions
	{
		return LogOptions::defaults()
			->logAll()
			->logExcept(['updated_at'])
			->logOnlyDirty()
			->dontSubmitEmptyLogs();
	}
}
