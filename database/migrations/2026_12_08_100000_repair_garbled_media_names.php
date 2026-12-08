<?php

use App\Support\FileName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
	public function up(): void
	{
		DB::table('media')
			->select('id', 'original_name')
			->whereNotNull('original_name')
			->orderBy('id')
			->chunkById(500, function ($rows) {
				foreach ($rows as $row) {
					$clean = FileName::clean($row->original_name);

					if ($clean !== $row->original_name) {
						DB::table('media')->where('id', $row->id)->update(['original_name' => $clean]);
					}
				}
			});
	}

	public function down(): void
	{
	}
};
