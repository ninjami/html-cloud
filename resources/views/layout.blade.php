<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'html.cloud — Private HTML file sharing')</title>
  <meta name="description" content="@yield('description', 'Share an HTML file with a private link. Encrypted in your browser before upload — only people with your link can read it. Not even us. No sign-up.')">
  <meta name="robots" content="@yield('robots', 'index, follow')">
  <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
  <meta name="theme-color" content="#0e0f13" media="(prefers-color-scheme: dark)">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="html.cloud">
  <meta property="og:title" content="@yield('og_title', 'html.cloud — Private HTML file sharing')">
  <meta property="og:description" content="@yield('og_description', 'Share an HTML file with a private link. Encrypted in your browser.')">
  <meta property="og:url" content="@yield('canonical', config('app.url'))">
  <meta property="og:image" content="{{ config('app.url') }}/og-image.png">

  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">

  <!-- Twitter / X -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="@yield('og_title', 'html.cloud — Private HTML file sharing')">
  <meta name="twitter:description" content="@yield('og_description', 'Share an HTML file with a private link. Encrypted in your browser.')">
  <meta name="twitter:image" content="{{ config('app.url') }}/og-image.png">

  <link rel="canonical" href="@yield('canonical', config('app.url'))">

  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png">

  @if (config('app.view_domain'))
  {{-- Read by resources/js/share-links.js to build share links. --}}
  <meta name="hc-view-domain" content="{{ config('app.view_domain') }}">
  @endif

  @vite('resources/css/app.css')
  @stack('head')
</head>
<body>
  @yield('content')
  @stack('scripts')
</body>
</html>
