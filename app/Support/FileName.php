<?php

namespace App\Support;

class FileName
{
	// Repairs UTF-8 names that were read as CP437 (e.g. by an unzip tool), so "┬⌐" becomes "©".
	public static function clean(?string $name): ?string
	{
		if ($name === null || !preg_match('/[\x{2500}-\x{257F}\x{2310}]/u', $name)) {
			return $name;
		}

		$bytes = @iconv('UTF-8', 'CP437', $name);

		if ($bytes === false || $bytes === $name || !mb_check_encoding($bytes, 'UTF-8')) {
			return $name;
		}

		return $bytes;
	}
}
