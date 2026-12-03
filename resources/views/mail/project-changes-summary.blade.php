<!DOCTYPE html>
<html lang="de">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Änderungen an Projekten</title>
	<style>
		@media (max-width: 480px) {
			.wordmark { width: 120px !important; height: auto !important; }
		}
	</style>
</head>
<body style="margin:0;padding:0;background:#ffffff;color:#000000;font-family:Helvetica,Arial,sans-serif;font-size:14px;line-height:1.4;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;">
		<tr>
			<td style="padding:24px 16px;">
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:0 auto;">
					<tr>
						<td style="padding-bottom:32px;">
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
								<tr>
									<td valign="top" style="padding-bottom:16px;border-bottom:1px solid #000000;">
										<img src="{{ $message->embed(resource_path('images/mail/symbol.png')) }}" width="32" height="32" alt="" style="display:block;border:0;">
									</td>
									<td valign="top" align="right" style="padding-bottom:16px;border-bottom:1px solid #000000;">
										<table role="presentation" cellpadding="0" cellspacing="0">
											<tr>
												<td valign="top" style="padding-right:20px;">
													<img src="{{ $message->embed(resource_path('images/mail/wa.png')) }}" width="160" height="37" alt="weberbrunner architektur" class="wordmark" style="display:block;border:0;">
												</td>
												<td valign="top">
													<img src="{{ $message->embed(resource_path('images/mail/wpa.png')) }}" width="160" height="57" alt="weberbrunner pischetsrieder architektur" class="wordmark" style="display:block;border:0;">
												</td>
											</tr>
										</table>
									</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td style="padding-bottom:24px;">
							<h1 style="margin:0 0 8px;font-size:20px;font-weight:bold;">Änderungen an Projekten</h1>
							<p style="margin:0;">{{ $period }} · {{ count($projects) }} {{ count($projects) === 1 ? 'Projekt' : 'Projekte' }}</p>
						</td>
					</tr>
					@foreach ($projects as $project)
						<tr>
							<td style="padding-bottom:24px;">
								<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
									<tr>
										<td colspan="2" style="padding:0 0 6px;border-bottom:1px solid #000000;">
											@if ($project['uuid'] && !$project['deleted'])
												<a href="{{ url('/dashboard/arbeiten/' . $project['uuid']) }}" style="color:#000000;font-weight:bold;font-size:16px;text-decoration:none;">{{ $project['title'] }}</a>
											@else
												<span style="font-weight:bold;font-size:16px;">{{ $project['title'] }}@if ($project['deleted']) (gelöscht)@endif</span>
											@endif
											<br>
											<span style="font-size:13px;">
												{{ $project['publish'] ? 'Publiziert' : 'Nicht publiziert' }} · {{ implode(', ', $project['people']) }}
											</span>
										</td>
									</tr>
									@foreach ($project['lines'] as $line)
										<tr>
											<td valign="top" width="35%" style="padding:5px 12px 5px 0;border-bottom:1px solid #d9d9d9;font-weight:bold;">{{ $line['label'] }}</td>
											<td valign="top" style="padding:5px 0;border-bottom:1px solid #d9d9d9;">{{ $line['text'] }}</td>
										</tr>
									@endforeach
								</table>
							</td>
						</tr>
					@endforeach
					<tr>
						<td>
							<a href="{{ $url }}" style="color:#000000;">Alle Änderungen im Dashboard ansehen</a>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
