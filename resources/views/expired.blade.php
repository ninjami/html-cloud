@extends('layout')
@section('title', ($takenDown ?? false) ? 'Page removed — html.cloud' : 'File not found — html.cloud')
@section('robots', 'noindex, nofollow')

@section('content')
<div class="shell">
  <header class="topbar">
    <a href="{{ \App\Support\ShareLinks::mainUrl() }}" class="wordmark" aria-label="html.cloud"></a>
    <span class="topbar-tagline">encrypted in your browser</span>
  </header>

  <main style="display:flex;flex-direction:column;align-items:center;padding:80px 56px;">
    <div class="error-inner">
      <div class="error-icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>
        </svg>
      </div>
      @if ($takenDown ?? false)
        <h2 class="error-title">This page was removed</h2>
        <p class="error-body">html.cloud took it down after it was reported as phishing, malware or another scam. If a message sent you here asking you to sign in or pay, don’t trust it.</p>
        <a href="{{ \App\Support\ShareLinks::mainUrl() }}" class="error-link">← Back to html.cloud</a>
      @else
        <h2 class="error-title">This file is gone</h2>
        <p class="error-body">It may have expired or been removed by its owner.</p>
        <a href="{{ \App\Support\ShareLinks::mainUrl() }}" class="error-link">← Share a new file</a>
      @endif
    </div>
  </main>
</div>
@endsection
