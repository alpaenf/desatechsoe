<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="theme-color" content="#173B70" />
        <meta property="og:type" content="website" />
        <meta property="og:locale" content="id_ID" />
        <meta property="og:site_name" content="{{ config('app.name', 'Desa Ciwuni') }}" />
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <title inertia>{{ config('app.name', 'DesaOne') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net" />
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="bg-[#F8FAFC] text-[#0F172A] antialiased">
        @inertia
    </body>
</html>
