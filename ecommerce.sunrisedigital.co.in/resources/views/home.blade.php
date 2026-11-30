<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <title>{{ config('app.name', 'Sunrise') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-[#f7f4ef] text-[#1c1c1c] antialiased">
    @include('partials.store-header')
    @include('partials.store-banner')
    {{-- @include('partials.store-process') --}}
    {{-- @include('partials.store-process-steps') --}}
    {{-- @include('partials.store-why')
    @include('partials.store-journey')
    @include('partials.store-industries')
    @include('partials.store-creative')
    @include('partials.store-portfolio')
    @include('partials.store-testimonials') --}}
    @include('partials.store-categories')
    @include('partials.store-deals')
    @include('partials.store-best-sellers')
    @include('partials.store-plans')
    @include('partials.store-signature')
    @include('partials.store-footer')
</body>
</html>
