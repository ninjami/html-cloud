<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SitemapController;
use App\Support\ShareLinks;
use Illuminate\Support\Facades\Route;

// Shares on their own domain (see App\Support\ShareLinks). Registered first so
// these hosts never fall through to the site's own pages below: a share host
// serves its document and the API, nothing else.
if (($viewDomain = ShareLinks::viewDomain()) !== null) {
    $nothingElse = fn () => abort(404);

    Route::domain('{document}.'.$viewDomain)->group(function () use ($nothingElse) {
        Route::get('/{slug?}', [DocumentController::class, 'viewer'])
            ->where('slug', '[A-Za-z0-9-]+')
            ->name('viewer.share');
        Route::any('{path}', $nothingElse)->where('path', '(?!api/|up$).+');
    });

    // The apex holds documents whose mixed-case ID cannot be a hostname. When
    // the view domain is the main domain itself, /v/ below does that job.
    if ($viewDomain !== ShareLinks::mainHost()) {
        Route::domain($viewDomain)->group(function () use ($nothingElse) {
            Route::get('/v/{document}/{slug?}', [DocumentController::class, 'viewer'])
                ->where('slug', '[A-Za-z0-9-]+')
                ->name('viewer.apex');
            Route::get('/', fn () => redirect()->away(ShareLinks::mainUrl()));
            Route::any('{path}', $nothingElse)->where('path', '(?!api/|up$).+');
        });
    }
}

Route::view('/', 'home')->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Content / discoverability pages (static, no DB).
Route::view('/security', 'pages.security')->name('security');
Route::view('/cli', 'pages.cli')->name('cli');
Route::view('/mcp', 'pages.mcp')->name('mcp');
Route::view('/extension-privacy', 'pages.extension-privacy')->name('extension.privacy');
Route::view('/mcp-privacy', 'pages.mcp-privacy')->name('mcp.privacy');

// Comparison pages.
Route::view('/vs/netlify-drop', 'pages.vs.netlify-drop')->name('vs.netlify');
Route::view('/vs/codepen', 'pages.vs.codepen')->name('vs.codepen');
Route::view('/vs/google-drive-dropbox', 'pages.vs.google-drive-dropbox')->name('vs.drive');
Route::view('/vs/email-attachment', 'pages.vs.email-attachment')->name('vs.email');
Route::view('/vs/claude-artifacts', 'pages.vs.claude-artifacts')->name('vs.artifacts');

// Use-case landing pages.
Route::view('/share-claude-artifact', 'pages.use.claude-artifact')->name('use.claude');
Route::view('/share-ai-presentation', 'pages.use.ai-presentation')->name('use.presentation');
Route::view('/send-private-client-report', 'pages.use.client-report')->name('use.report');
Route::view('/share-internal-document', 'pages.use.internal-document')->name('use.internal');

// "Uploaded from this device" — a client-side list built from localStorage.
// No DB: the page is static; the registry lives only in the visitor's browser.
Route::view('/uploads', 'uploads')->name('uploads');

// {document} binds only live documents; missing or expired ones render the
// "expired" page with a 404 (see bootstrap/app.php). With a share domain set,
// the viewer redirects from here to the document's own address.
Route::get('/v/{document}/{slug?}', [DocumentController::class, 'viewer'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->name('viewer');
Route::get('/e/{document}', [DocumentController::class, 'editor'])->name('editor');
