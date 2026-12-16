@props(['judul' => null, 'skrip' => [], 'kelasBody' => ''])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Pantau status mesin, output, downtime, dan OEE lini produksi.">
    <title>{{ $judul ? $judul.' · ' : '' }}{{ config('app.name', 'Monitoring Produksi') }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,100..900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js', ...$skrip])
</head>
<body class="{{ $kelasBody }}">
    {{ $slot }}
    @include('partials.toast')
</body>
</html>
