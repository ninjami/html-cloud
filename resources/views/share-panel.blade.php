{{-- The panel the Claude connector opens in a conversation. Rendered by
     App\Support\SharePanel and sent to Claude over MCP, never served as a page.
     Everything is inline: the panel may only connect to html.cloud's API. --}}
<!doctype html>
<html lang="en" data-base-url="{{ $baseUrl }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>html.cloud private share</title>
<style>
  /* The site's tokens (resources/css/app.css), as light-dark() so the panel
     follows Claude's theme rather than the system's. */
  :root {
    color-scheme: light dark;
    --bg: light-dark(#ffffff, #0e0f13);
    --paper: light-dark(#f4f4f6, #191b21);
    --ink: light-dark(#0a0a0a, #eaeaec);
    --ink2: light-dark(#3a3a3a, #b0b3b8);
    --rule: light-dark(rgba(10,10,10,0.26), rgba(255,255,255,0.26));
    --accent: light-dark(#2348ff, #7ea3ff);
    --button: light-dark(#2348ff, #2165ff);
    --accent-soft: light-dark(rgba(35,72,255,0.09), rgba(33,101,255,0.20));
    --warn: light-dark(#8a5a1f, #d0a15c);
  }
  *, *::before, *::after { box-sizing: border-box; }
  [hidden] { display: none !important; }
  body {
    margin: 0; padding: 18px;
    background: var(--bg); color: var(--ink);
    font: 14px/1.5 "IBM Plex Sans", system-ui, sans-serif;
  }
  header { display: flex; align-items: center; gap: 8px; }
  h1 { margin: 0; font-size: 15px; font-weight: 600; }
  #status { margin: 4px 0 0; color: var(--ink2); }
  #status[data-state="done"] { color: var(--accent); }
  #status[data-state="error"] { color: var(--warn); }
  .link { margin-top: 14px; }
  .link label { display: block; margin-bottom: 4px; font-weight: 600; }
  .link label span { font-weight: 400; color: var(--ink2); }
  .field { display: flex; flex-wrap: wrap; gap: 8px; }
  .field input {
    flex: 1 1 200px; min-width: 0; height: 40px; padding: 0 10px;
    border: 1px solid var(--rule); border-radius: 8px;
    background: var(--paper); color: var(--ink);
    font: 13px "IBM Plex Mono", ui-monospace, monospace; text-overflow: ellipsis;
  }
  button {
    height: 40px; padding: 0 16px; border: 1px solid var(--rule); border-radius: 8px;
    background: transparent; color: var(--ink); font: inherit; font-weight: 500; cursor: pointer;
  }
  button:hover { background: var(--paper); }
  button.primary { border-color: var(--button); background: var(--button); color: #fff; }
  button.primary:hover { filter: brightness(1.1); }
  @media (max-width: 420px) {
    .field input { flex-basis: 100%; }
    .field button { flex: 1; }
  }
  #drop {
    display: block; margin-top: 16px; padding: 14px; text-align: center; cursor: pointer;
    border: 1px dashed var(--rule); border-radius: 8px; color: var(--ink2);
  }
  #drop:hover, #drop.is-over { border-color: var(--accent); background: var(--accent-soft); color: var(--ink); }
  #file { position: absolute; width: 1px; height: 1px; opacity: 0; }
  #drop:focus-within, input:focus-visible, button:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
</style>
</head>
<body>
<header>
  @include('partials.cloud-mark', ['size' => 22])
  <h1>Private share</h1>
</header>
<p id="status" role="status">Ready. Your page is encrypted here in your browser, so html.cloud can't read it.</p>

<div id="links" hidden>
  <div class="link">
    <label for="share">Share link <span>· send this one</span></label>
    <div class="field">
      <input id="share" readonly>
      <button type="button" class="primary" data-copy="share">Copy</button>
      <button type="button" id="open">Open</button>
    </div>
  </div>
  <div class="link">
    <label for="edit">Edit link <span>· keep it private, it can change or delete the page</span></label>
    <div class="field">
      <input id="edit" readonly>
      <button type="button" data-copy="edit">Copy</button>
    </div>
  </div>
</div>

<label id="drop"><span id="drop-label">Ask Claude to share a page, or drop an HTML file here</span>
  <input id="file" type="file" accept=".html,.htm">
</label>

<script type="module">
{!! $script !!}
</script>
</body>
</html>
