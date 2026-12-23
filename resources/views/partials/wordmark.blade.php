{{-- The html.cloud logo, linking home: icon and name.
     Usage: @include('partials.wordmark', ['href' => ...]), default '/' --}}
<a href="{{ $href ?? '/' }}" class="wordmark" aria-label="html.cloud">
  @include('partials.logo-mark', ['size' => 28])
  <span class="wordmark-text">html<span>.cloud</span></span>
</a>
