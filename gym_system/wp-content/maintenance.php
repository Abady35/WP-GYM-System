<?php
/**
 * SPOR NATION maintenance page.
 *
 * WordPress loads this drop-in automatically (see wp_maintenance() in
 * wp-includes/load.php) while a manual core/plugin update is running, instead
 * of showing the bare "Briefly unavailable..." line.
 *
 * Kept dependency-free: no WordPress functions, no external assets.
 */

if ( ! headers_sent() ) {
	http_response_code( 503 );
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'Retry-After: 60' );
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta http-equiv="refresh" content="30">
	<title>SPOR NATION &ndash; Kısa bir bakım molası</title>
	<style>
		:root { color-scheme: dark; }
		* { box-sizing: border-box; }
		body {
			margin: 0;
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 24px;
			background: #0b0d0f;
			color: #f2f4f5;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
		}
		.card {
			width: 100%;
			max-width: 520px;
			padding: 40px 32px;
			border: 1px solid rgba(255, 255, 255, .12);
			border-radius: 18px;
			background: linear-gradient(160deg, #14181b, #0b0d0f);
			text-align: center;
		}
		.brand {
			margin: 0 0 6px;
			font-size: 13px;
			letter-spacing: .32em;
			text-transform: uppercase;
			color: #c6ff3d;
		}
		h1 {
			margin: 0 0 14px;
			font-size: clamp(24px, 6vw, 32px);
			line-height: 1.2;
		}
		p {
			margin: 0 0 10px;
			font-size: 16px;
			line-height: 1.6;
			color: #b6bec4;
		}
		.dot {
			display: inline-block;
			width: 8px;
			height: 8px;
			margin-right: 8px;
			border-radius: 50%;
			background: #c6ff3d;
			animation: pulse 1.6s ease-in-out infinite;
		}
		small {
			display: block;
			margin-top: 22px;
			font-size: 13px;
			color: #7f8a92;
		}
		@keyframes pulse {
			0%, 100% { opacity: 1; }
			50% { opacity: .25; }
		}
		@media (prefers-reduced-motion: reduce) {
			.dot { animation: none; }
		}
	</style>
</head>
<body>
	<main class="card">
		<p class="brand">Spor Nation</p>
		<h1>Kısa bir bakım molası</h1>
		<p><span class="dot" aria-hidden="true"></span>Gücünü keşfetmeye hazırlanıyoruz.</p>
		<p>Site birkaç dakika içinde yeniden yayında olacak. Bu sayfa kendini otomatik olarak yeniler.</p>
		<small>HTTP 503 &middot; Planlı bakım</small>
	</main>
</body>
</html>
