{{-- html.cloud logomark: a page breaking up into pixels. Same art as
     public/favicon.svg, drawn on multiples of 3 so it stays crisp at 16 px;
     extension/icon.svg is the finer version for 48 px and up. --}}
@php
  $s = $size ?? 16;
@endphp

<svg class="logo-mark" width="{{ $s }}" height="{{ $s }}" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
  <rect width="48" height="48" rx="10" fill="#2348ff"/>
  <path fill="#fff" d="M12 8a2 2 0 0 1 2-2H27L36 15V24H27V33H18V42H14a2 2 0 0 1-2-2z"/>
  <path fill="#a9b9ff" d="M27 6L36 15H27z"/>
  <path fill="#fff" d="M30 27h6v6h-6zM21 36h6v6h-6zM30 36h3v3h-3z"/>
</svg>
