@extends('layout')
@section('title', 'HTML Cloud — Private HTML file sharing')
@section('description', 'Share an HTML file with a private link. Encrypted in your browser before upload — only people with your link can read it. Not even us. No sign-up.')
@section('og_title', 'HTML Cloud — Private HTML file sharing')
@section('og_description', 'Drop an HTML file, get a private link. Encrypted in your browser. Built for AI-generated presentations and sensitive documents.')
@section('canonical', config('app.url'))

@push('head')
{{-- The hero headline (the page's LCP element) is set in Inter; preloading it lets the browser fetch the font before it has parsed the stylesheet. --}}
<link rel="preload" href="{{ Vite::asset('resources/fonts/inter-variable-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebSite",
  "name": "html.cloud",
  "alternateName": ["html cloud", "HTML Cloud", "htmlcloud"],
  "url": "{{ config('app.url') }}"
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "Organization",
  "name": "html.cloud",
  "url": "{{ config('app.url') }}",
  "logo": "{{ config('app.url') }}/apple-touch-icon.png",
  "sameAs": [
    "https://github.com/ninjami/html-cloud",
    "https://www.npmjs.com/package/html-cloud"
  ]
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebApplication",
  "name": "html.cloud",
  "alternateName": "html cloud",
  "url": "{{ config('app.url') }}",
  "description": "Private HTML file sharing. Drop an HTML file and get a shareable link — encrypted in your browser with AES-256-GCM before upload. Only people with the link can read the file.",
  "applicationCategory": "Utilities",
  "operatingSystem": "Any",
  "offers": { "@@type": "Offer", "price": "0", "priceCurrency": "USD" }
}
</script>
@endpush

@section('content')
<div class="shell home-swiss">
  @include('partials.topbar')

  <main class="home-main">
    <div class="hero">
      <h1 class="headline">Share an HTML file in seconds. <em>Private by design.</em></h1>
      <p class="hero-sub">
        HTML Cloud sends what AI makes for you as an encrypted link, not a public page.
      </p>
    </div>

    <div class="dropzone" id="dropzone">
      {{-- handwritten aside in the left margin; its arrow crosses the border into the zone.
           Hidden on viewports without a margin (see CSS). The bold label is the real instruction. --}}
      <div class="dropzone-note" aria-hidden="true">
        <span class="dropzone-note-text">drop it here</span>
        <svg class="dropzone-note-arrow" viewBox="0 0 210 100" fill="none" stroke="currentColor"
             stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
          <path d="M8 8 C24 60 92 96 196 66"/>
          <path d="M180 48 L198 66 L178 82"/>
        </svg>
      </div>
      @foreach (['top:22%;left:17%', 'top:28%;right:15%;transition-delay:.06s', 'bottom:24%;left:27%;transition-delay:.12s', 'bottom:30%;right:23%;transition-delay:.09s'] as $pos)
        <span class="dropzone-spark" style="{{ $pos }}" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 1c1 5 3 7 8 8-5 1-7 3-8 8-1-5-3-7-8-8 5-1 7-3 8-8z"/></svg>
        </span>
      @endforeach
      <div class="dropzone-label">Drop an HTML file here</div>
      <div class="dropzone-sub">
        or <label for="file-input" class="file-link">choose from your computer</label>
        <input type="file" id="file-input" accept=".html,.htm" style="display:none">
      </div>
      <p class="dropzone-limits">One .html file, up to 10 MB. No account needed.</p>

      <div class="dropzone-hover-overlay" aria-hidden="true"><span>Drop to encrypt &amp; share</span></div>
    </div>

    @include('partials.version-prompt')

    <div class="uploading-state hidden" id="uploading-state">
      <div class="uploading-spinner"></div>
      <span class="uploading-text">Encrypting &amp; uploading…</span>
    </div>

    {{-- Filled from this browser's own upload list (never the server); stays
         hidden for anyone who hasn't shared from here. --}}
    <section class="recent-uploads hidden" id="recent-uploads" aria-labelledby="recent-uploads-title">
      <div class="recent-uploads-head">
        <h2 class="recent-uploads-title" id="recent-uploads-title">Your uploads <span>kept in this browser, not on our servers</span></h2>
        <a class="recent-uploads-all" href="{{ route('uploads') }}">See all →</a>
      </div>
      <ul class="recent-uploads-list" id="recent-uploads-list"></ul>
      <input type="file" id="recent-uploads-file" accept=".html,.htm" hidden>
    </section>

    @include('partials.shred-story')

    @include('partials.who-uses')

    @include('partials.claude-story')

    <section class="home-info">
      <h2 class="home-info-h2">When to use it over the usual routes</h2>
      <ul class="home-routes">
        <li class="home-route">
          <span class="home-route-mark" aria-hidden="true">✕</span>
          <span class="home-route-who"><a href="{{ route('vs.netlify') }}">Netlify Drop</a> &amp; <a href="{{ route('vs.codepen') }}">CodePen</a></span>
          <span class="home-route-what">put your file at a public URL anyone can stumble onto</span>
        </li>
        <li class="home-route">
          <span class="home-route-mark" aria-hidden="true">✕</span>
          <span class="home-route-who"><a href="{{ route('vs.drive') }}">Google Drive &amp; Dropbox</a></span>
          <span class="home-route-what">make an HTML file download instead of open as a page</span>
        </li>
        <li class="home-route">
          <span class="home-route-mark" aria-hidden="true">✕</span>
          <span class="home-route-who"><a href="{{ route('vs.email') }}">Email attachments</a></span>
          <span class="home-route-what">.html files are often blocked or flagged outright</span>
        </li>
        <li class="home-route home-route-us">
          <span class="home-route-mark" aria-hidden="true">→</span>
          <span class="home-route-who">html.cloud</span>
          <span class="home-route-what">a private, encrypted link that renders as the page</span>
        </li>
      </ul>
    </section>
  </main>

  @include('partials.footer', ['showAbout' => false])
</div>
@endsection

@push('scripts')
@vite(['resources/js/upload.js', 'resources/js/who-uses.js', 'resources/js/claude-story.js', 'resources/js/shred-story.js'])
@endpush
