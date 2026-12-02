<?php

namespace App\Models;

use App\Traits\HasPublishScope;
use App\Traits\HasUuid;
use App\Traits\LogsProjectActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Media extends Model
{
	use HasFactory, HasPublishScope, HasUuid, LogsActivity, LogsProjectActivity;

	protected $fillable = [
		'uuid',
		'file',
		'original_name',
		'mime_type',
		'size',
		'alt',
		'caption',
		'credits',
		'width',
		'height',
		'is_teaser',
		'is_og',
		'is_download',
		'publish',
		'sort_order',
	];

	protected $casts = [
		'is_teaser' => 'boolean',
		'is_og' => 'boolean',
		'is_download' => 'boolean',
		'publish' => 'boolean',
		'size' => 'integer',
		'width' => 'integer',
		'height' => 'integer',
	];

	public function mediable(): MorphTo
	{
		return $this->morphTo();
	}

	protected $appends = ['is_image'];

	public function getIsImageAttribute(): bool
	{
		return str_starts_with($this->mime_type, 'image/');
	}

	public function getOrientationAttribute(): string
	{
		if (!$this->width || !$this->height) {
			return 'unknown';
		}
		if ($this->width > $this->height) {
			return 'landscape';
		}
		if ($this->height > $this->width) {
			return 'portrait';
		}
		return 'square';
	}

	public function getActivitylogOptions(): LogOptions
	{
		return LogOptions::defaults()
			->logAll()
			->logOnlyDirty();
	}
}
