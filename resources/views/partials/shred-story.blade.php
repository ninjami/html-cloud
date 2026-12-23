{{-- "What happens to your file", for people who will never read /security: a page
     goes through a shredder at the edge of your browser, html.cloud gets the
     strips and passes them on, and only when the link's key lands on the lock in
     the other browser does the page appear.

     One conveyor, two layers moving as one: the readable page shows only before
     the shredder, the strips only after it (see the two clip paths). All motion is CSS (app.css); shred-story.js pauses it off screen. With reduced
     motion the three resting states show at once. --}}
@php
  $strips = ['q7#xK2vR9m', 'Zp4&dL8wT1', 'e9Hs%3nBu6', 'V2k!yG7cQx', 'f5Rj@8MaW3', 'N6t$bE1zPo', 'h3XcU*9iL4', 'D8w^rS5vK7'];
  // Where each strip lands in the heap at html.cloud: x, y, rotation.
  $heap = [[-14, 6, -9], [10, 2, 7], [-6, -3, 4], [16, 1, -12], [-18, -2, 8], [5, -5, -5], [14, -8, 11], [-8, -12, -7]];
@endphp
<section class="shred" aria-labelledby="shred-title">
  <h2 class="shred-title" id="shred-title">Shredded before it leaves your browser</h2>

  <div class="shred-stage" id="shred-stage" aria-hidden="true">
    <svg class="shred-scene" viewBox="0 -44 820 262" fill="none" stroke-linecap="round" stroke-linejoin="round">
      <defs>
        <clipPath id="shred-before"><path d="M0 -44H227V218H0Z"/></clipPath>
        <clipPath id="shred-after"><path d="M227 -44H820V218H227Z"/></clipPath>
        <g id="shred-page">
          <rect width="96" height="120" rx="3" class="shred-paper"/>
          <text x="10" y="21" class="shred-page-title">Our offer</text>
          <path d="M10 32H78M10 41H64" class="shred-page-line"/>
          <path d="M14 84V70M30 84V62M46 84V66M62 84V52M78 84V56" class="shred-page-bar"/>
          <path d="M10 96H50" class="shred-page-line"/>
          <text x="10" y="112" class="shred-page-sum">€ 48,000</text>
        </g>
        <g id="shred-heap">
          @foreach ($strips as $i => $strip)
            <g transform="translate({{ $heap[$i][0] }} {{ $heap[$i][1] + $i * 15 }}) rotate({{ $heap[$i][2] }} 48 6)">
              <rect y="2" width="96" height="11" rx="1.5" class="shred-paper"/>
              <text x="6" y="10.5" class="shred-strip-text">{{ $strip }}</text>
            </g>
          @endforeach
        </g>
      </defs>

      {{-- The link's route, over the top: it never passes through html.cloud. --}}
      <path d="M227 14C320 -44 650 -66 698 108" class="shred-route"/>

      {{-- The three places --}}
      <g class="shred-ink">
        <path d="M22 18C80 15 160 16 225 17C227 70 226 140 225 194C160 196 90 197 23 194C21 140 20 70 22 18Z" class="shred-fill"/>
        <path d="M22 37C90 35 160 36 225 36"/>
        <circle cx="33" cy="27" r="2.4"/><circle cx="42" cy="27" r="2.4"/><circle cx="51" cy="27" r="2.4"/>

        <path d="M322 186C288 184 280 140 314 128C306 78 356 48 392 70C414 26 482 34 490 82C532 82 544 140 510 156C516 178 500 187 482 186C430 190 372 190 322 186Z" class="shred-fill"/>

        <path d="M595 17C660 15 740 16 798 18C800 70 799 140 797 194C730 197 660 196 595 194C594 140 593 70 595 17Z" class="shred-fill"/>
        <path d="M595 36C660 35 730 36 798 37"/>
        <circle cx="769" cy="27" r="2.4"/><circle cx="778" cy="27" r="2.4"/><circle cx="787" cy="27" r="2.4"/>
      </g>

      {{-- What stays put while copies travel on: your own file, and the shreds
           html.cloud keeps --}}
      <use href="#shred-page" x="62" y="54"/>
      <use href="#shred-heap" x="362" y="61" class="shred-kept"/>

      {{-- The conveyor --}}
      <g clip-path="url(#shred-before)"><g class="shred-move"><use href="#shred-page" x="62" y="54"/></g></g>
      <g clip-path="url(#shred-after)" class="shred-bits">
        <g class="shred-move">
          @foreach ($strips as $i => $strip)
            <g class="shred-strip" style="--x:{{ $heap[$i][0] }}px;--y:{{ $heap[$i][1] + 7 }}px;--r:{{ $heap[$i][2] }}deg">
              <rect x="62" y="{{ 56 + $i * 15 }}" width="96" height="11" rx="1.5" class="shred-paper"/>
              <text x="68" y="{{ 64.5 + $i * 15 }}" class="shred-strip-text">{{ $strip }}</text>
            </g>
          @endforeach
        </g>
      </g>

      {{-- The other browser: locked until the link lands --}}
      <use href="#shred-page" x="650" y="54" class="shred-result"/>
      <g class="shred-lock">
        <circle cx="698" cy="114" r="21" class="shred-ink shred-fill-accent"/>
        <path d="M695 114L691.5 124H704.5L701 114Z" class="shred-keyhole"/><circle cx="698" cy="109" r="5.5" class="shred-keyhole"/>
      </g>

      {{-- Resting states, for reduced motion only --}}
      <g class="shred-still">
        <use href="#shred-heap" x="362" y="61"/><use href="#shred-page" x="650" y="54"/>
      </g>

      {{-- The shredder, on top of what passes through it --}}
      <g class="shred-ink shred-machine">
        <path d="M208 42C222 40 236 41 247 43C249 90 248 140 246 184C234 186 220 186 209 184C207 140 206 90 208 42Z" class="shred-fill-accent"/>
        <path d="M227 56V170" class="shred-teeth"/>
      </g>

      <g class="shred-link-move">
        <rect x="184" y="0" width="86" height="28" rx="14" class="shred-link"/>
        <circle cx="202" cy="14" r="4.6" class="shred-link-key"/>
        <path d="M206.6 14H221M216 14V18.5M221 14V18.5" class="shred-link-key"/>
        <text x="230" y="18.5" class="shred-link-text">link</text>
      </g>
    </svg>
  </div>

  <ol class="shred-steps">
    <li>
      <b>In your browser</b>
      A copy of your file is shredded into gibberish. Only that is sent.
    </li>
    <li>
      <b>At html.cloud</b>
      We only ever get the shreds. We can’t put them back together.
    </li>
    <li>
      <b>With your link</b>
      They get the shreds too, and the key in your link restores the page.
    </li>
  </ol>

  <p class="shred-more">
    <a href="{{ route('security') }}">How it really works →</a>
    <a href="{{ route('security') }}#threat-model">What it doesn’t protect against →</a>
  </p>
</section>
