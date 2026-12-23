<header class="topbar">
  <a href="/" class="wordmark" aria-label="html.cloud"></a>
  <div class="topbar-right">
    <a href="{{ route('mcp') }}" class="topbar-link topbar-link-claude" title="Let Claude share your HTML for you">For Claude</a>
    <a href="{{ route('uploads') }}" class="topbar-link">Your uploads</a>
    <a href="https://github.com/ninjami/html-cloud" class="topbar-github" rel="noopener" target="_blank" title="html.cloud is open source — read the code on GitHub" aria-label="Source code on GitHub">
      @include('partials.github-icon', ['size' => 20])
    </a>
  </div>
</header>
