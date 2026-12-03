<?php

return [
	'summary_recipients' => array_values(array_filter(array_map('trim', explode(',', (string) env('PROJECT_CHANGES_SUMMARY_TO', ''))))),
	'summary_timezone' => 'Europe/Zurich',
];
