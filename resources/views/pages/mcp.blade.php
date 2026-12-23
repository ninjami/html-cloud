@extends('pages.content')

@section('title', 'Let Claude share your HTML for you — html.cloud for Claude')
@section('description', 'Add html.cloud to Claude so it can privately share the HTML it makes for you, with a link. Connect it in one click: no download, no account, no setup files. Encrypted before upload.')
@section('og_title', 'Let Claude share your HTML privately')
@section('og_description', 'A one-click connector that lets Claude turn the HTML it generates into a private, encrypted share link. No download, no account.')
@section('canonical', config('app.url') . '/mcp')

@php
  $connectorUrl = rtrim(config('app.url'), '/').route('mcp.connector', absolute: false);
  $listingUrl = 'https://claude.ai/directory/connectors/html-cloud';
  // Versioned GitHub release asset — stable across future releases.
  $mcpbUrl = 'https://github.com/ninjami/html-cloud/releases/download/mcp-v0.7.0/html-cloud.mcpb';
@endphp

@push('head')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "SoftwareApplication",
  "name": "html.cloud for Claude",
  "url": "{{ config('app.url') }}/mcp",
  "applicationCategory": "DeveloperApplication",
  "operatingSystem": "Web, macOS, Windows",
  "offers": { "@@type": "Offer", "price": "0", "priceCurrency": "USD" },
  "installUrl": "{{ $listingUrl }}",
  "description": "A connector that lets Claude share generated HTML as a private, end-to-end encrypted link."
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    {
      "@@type": "Question",
      "name": "Is my HTML really private?",
      "acceptedAnswer": { "@@type": "Answer", "text": "Yes. It is encrypted with AES-256-GCM in your browser before anything is uploaded. The key lives in the share link after the # and is never sent to html.cloud, which only ever stores ciphertext. Claude itself does see the page and its links, since it wrote the page and hands you the links." }
    },
    {
      "@@type": "Question",
      "name": "Do I need an account, or to pay?",
      "acceptedAnswer": { "@@type": "Answer", "text": "No. html.cloud is free and has no accounts, for you or for the people you share with." }
    },
    {
      "@@type": "Question",
      "name": "Can I change or remove a page after sharing?",
      "acceptedAnswer": { "@@type": "Answer", "text": "Yes. Ask Claude to change the page and it is updated at the same link. Every share also comes with a private edit link for replacing the page, changing when it expires, or deleting it." }
    }
  ]
}
</script>
@endpush

@section('page')
<div class="content-eyebrow">For Claude</div>
<h1 class="content-title">Let Claude share your HTML for you</h1>

<p class="content-lead">
  Made a report, a proposal or a page with Claude? Ask Claude to <em>share it privately</em>,
  and you get a link to send on.
</p>

<a class="btn-main" href="{{ $listingUrl }}" rel="noopener" target="_blank">Add to Claude</a>
<p class="btn-sub">Free · nothing to install · no account</p>

<div class="mcp-demo" id="mcp-demo" aria-label="Example conversation with Claude">
  <div class="mcp-turn mcp-anim" style="--t: .4s">
    <span class="mcp-who">You</span>
    <div class="mcp-msg mcp-msg-you">
      This proposal looks great. Can you share it privately so I can send the client a link?
    </div>
  </div>
  <div class="mcp-turn mcp-anim" style="--t: 1.5s; --t2: 3.1s">
    <span class="mcp-who">Claude</span>
    <div class="mcp-msg mcp-msg-claude">
      <span class="mcp-dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <div class="mcp-text"><div>
        Here's a private link to the proposal — anyone you send it to can open it, and it expires in 30 days:
        <span class="mcp-demo-link">kt4en7xq2a.htmlcloud.page#b3FvXy…</span>
      </div></div>
    </div>
  </div>
  <div class="mcp-turn mcp-anim" style="--t: 5.4s">
    <span class="mcp-who">You</span>
    <div class="mcp-msg mcp-msg-you">
      Perfect. Could you make the title bigger and add a short “next steps” section at the end?
    </div>
  </div>
  <div class="mcp-turn mcp-anim" style="--t: 6.5s; --t2: 8.3s">
    <span class="mcp-who">Claude</span>
    <div class="mcp-msg mcp-msg-claude">
      <span class="mcp-dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <div class="mcp-text"><div>
        Done — I updated the page in place. The link is the same one, so the client will see the new version:
        <span class="mcp-demo-link">kt4en7xq2a.htmlcloud.page#b3FvXy… <span class="mcp-demo-tag">same link</span></span>
      </div></div>
    </div>
  </div>
  <button type="button" class="mcp-replay mcp-anim" style="--t: 9.4s" hidden>
    <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 8a5.5 5.5 0 1 0 1.6-3.9"/><path d="M2.5 2.5v3h3"/></svg>
    Replay
  </button>
</div>
<script nonce="{{ Vite::cspNonce() }}">
(() => {
  // Progressive: without JS the conversation plays once on load. With JS it
  // waits until the card is on screen, and gets a Replay button.
  const demo = document.getElementById('mcp-demo');
  const replay = demo.querySelector('.mcp-replay');
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  demo.classList.add('is-waiting');
  new IntersectionObserver((entries, observer) => {
    if (!entries.some(e => e.isIntersecting)) return;
    demo.classList.remove('is-waiting');
    observer.disconnect();
  }, { threshold: 0.2 }).observe(demo);

  replay.hidden = false;
  replay.addEventListener('click', () => {
    const running = document.getAnimations?.().filter(a => demo.contains(a.effect.target)) ?? [];
    if (running.length) {
      running.forEach(a => { a.cancel(); a.play(); }); // back to time zero, delays included
      return;
    }
    demo.classList.add('is-reset');
    void demo.offsetWidth; // flush so the animations restart from zero
    demo.classList.remove('is-reset');
  });
})();
</script>

<section class="content-section">
  <h2 class="content-h2">How to use it</h2>
  <ol class="steps">
    <li class="step">
      <span class="step-num">1</span>
      <div class="step-body">
        <p><strong>Add html.cloud</strong> from <a href="{{ $listingUrl }}" rel="noopener" target="_blank">Claude’s directory</a>.</p>
      </div>
    </li>
    <li class="step">
      <span class="step-num">2</span>
      <div class="step-body">
        <p><strong>Open the panel.</strong> In a chat, say <em>“Open the html.cloud share panel.”</em></p>
      </div>
    </li>
    <li class="step">
      <span class="step-num">3</span>
      <div class="step-body">
        <p><strong>Ask Claude to share your page</strong>, and click <em>Allow</em> when it asks. The panel encrypts the page in your browser and gives you the link.</p>
      </div>
    </li>
  </ol>
</section>

<section class="content-section">
  <h2 class="content-h2">Then just keep talking</h2>
  <p class="content-p">
    Links expire after 30 days unless you ask for 7 days or no expiry. Want a change? Ask for it,
    and the link you already sent shows the new version.
  </p>
  <pre class="content-codeblock"><code>Make the title bigger and add next steps, then update the page.</code></pre>
</section>

<section class="content-section">
  <h2 class="content-h2">Questions</h2>
  <div class="faq">
    <details class="faq-item">
      <summary>Is my HTML really private?</summary>
      <p>Yes. It’s encrypted in your browser before anything is uploaded, and the key lives in the link, after the <code>#</code>. It’s never sent to us, so we only store scrambled bytes we can’t read. Claude itself does see the page and its links, since it wrote the page and hands you the links. <a href="{{ route('security') }}">How it works</a> · <a href="{{ route('mcp.privacy') }}">Privacy policy</a></p>
    </details>
    <details class="faq-item">
      <summary>Who can see a page I shared?</summary>
      <p>Anyone who has the full link, and nobody else. Send it only to the people meant to read it, and set a short expiry for anything sensitive.</p>
    </details>
    <details class="faq-item">
      <summary>Can I change or remove a page after sharing?</summary>
      <p>Yes. Ask Claude to change it, or use the private edit link that comes with every share to replace the page, change when it expires, or delete it.</p>
    </details>
    <details class="faq-item">
      <summary>Claude can’t find html.cloud, or can’t use the panel</summary>
      <p>Check that html.cloud is connected in your <a href="https://claude.ai/customize/connectors" rel="noopener" target="_blank">connectors</a>, then start a new chat. If Claude opens the panel but can’t share for you, save the page as an <code>.html</code> file and drop it into the panel. On Team and Enterprise plans, an owner may have to add the connector first.</p>
    </details>
    <details class="faq-item">
      <summary>Why not just publish the artifact?</summary>
      <p>Do, when the page is meant for everyone. html.cloud is for pages that are sensitive or going to someone outside your organisation. <a href="{{ route('vs.artifacts') }}">More on when to use which</a></p>
    </details>
  </div>
</section>

<section class="content-section other-ways">
  <h2 class="content-h2">Other ways to connect</h2>
  <p class="content-p">The connector is the easiest choice for most people. These suit special cases.</p>
  <div class="faq">
    <details class="faq-item">
      <summary>Claude Code</summary>
      <p>One command, using <a href="https://nodejs.org" rel="noopener" target="_blank">Node.js</a> 20 or newer:</p>
      <pre class="content-codeblock"><code>claude mcp add html-cloud -- npx -y html-cloud-mcp</code></pre>
    </details>
    <details class="faq-item">
      <summary>Claude Desktop extension</summary>
      <p>Shares without a panel, and can send a finished <code>.html</code> file straight from your computer, which suits very large pages. <a href="{{ $mcpbUrl }}">Download the extension</a> (macOS and Windows) and double-click it. Claude Desktop warns about full access to your computer for every extension installed from a file; this one is <a href="https://github.com/ninjami/html-cloud/tree/main/mcp" rel="noopener" target="_blank">open source</a>.</p>
    </details>
    <details class="faq-item">
      <summary>Other apps that support MCP</summary>
      <p>Add the connector by its address:</p>
      <pre class="content-codeblock"><code>{{ $connectorUrl }}</code></pre>
      <p>The connector needs an app that can show MCP panels. For others, run the local server with Node.js 20 or newer:</p>
      <pre class="content-codeblock"><code>{
  "mcpServers": {
    "html-cloud": {
      "command": "npx",
      "args": ["-y", "html-cloud-mcp"]
    }
  }
}</code></pre>
    </details>
  </div>
</section>
@endsection
