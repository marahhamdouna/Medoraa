<!DOCTYPE html>
@php($locale = request()->cookie('dw_language') === 'en' ? 'en' : 'ar')
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
	<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">

			<title>Medora</title>
            <meta name="title" content="Medora">
            <meta name="description" content="{{ $locale === 'ar' ? 'اعثر على طبيب معتمد واحجز موعدًا يناسبك مع Medora.' : 'Find an approved doctor and book an available appointment with Medora.' }}">

            <link rel="icon" type="image/png" sizes="32x32" href="/favicon/favicon-32x32.png?v=2">
            <link rel="icon" type="image/svg+xml" sizes="any" href="/favicon/mark.svg">
            <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png?v=2">
            <link rel="manifest" href="/favicon/site.webmanifest?v=3">

			@vite('resources/application/main.ts')
	@inertiaHead
	</head>
	<body class="antialiased font-sans">
			@include('partials-loading', ['waitForApp' => true])
            @inertia
	</body>
</html>
