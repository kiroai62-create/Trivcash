@props(['title' => null, 'description' => null, 'noindex' => false, 'canonical' => null, 'bodyClass' => ''])
@php
    $fullTitle = $title ? $title.' | TrivCash' : 'TrivCash: credit card rewards and travel savings, explained';
    $description ??= 'TrivCash helps you understand your credit card rewards, compare cards for a purchase and plan travel with points, with every assumption and source shown.';
    $canonical ??= url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    @if($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="TrivCash">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:image" content="{{ asset('images/og-trivcash.png') }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <meta name="theme-color" content="#0b1f33">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen {{ $bodyClass }}">
    <a href="#main" class="skip-link">Skip to main content</a>
    {{ $slot }}
    @include('partials.confirm-dialog')
</body>
</html>
