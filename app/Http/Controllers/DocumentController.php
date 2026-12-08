<?php

namespace App\Http\Controllers;

use App\Enums\ClientKind;
use App\Enums\Expiry;
use App\Enums\StatCounter;
use App\Models\DailyStat;
use App\Models\Document;
use App\Support\ShareLinks;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Writes (update, expiry, settings, destroy) are guarded by the VerifyEditKey
 * middleware on their routes; a missing or expired {document} is a 404 before
 * any method here runs (see Document::resolveRouteBinding).
 */
class DocumentController extends Controller
{
    private const MAX_SIZE_BYTES = 10 * 1024 * 1024; // 10 MB of plaintext

    // Base64 of 10 MB plus IV and tag is ~13.4M characters. Capping at 14 MB
    // keeps the value inside MySQL's 16 MB mediumText column, so an oversized
    // upload fails validation instead of being truncated or erroring on insert.
    private const MAX_CIPHERTEXT_CHARS = 14 * 1024 * 1024;

    // GET /v/{document}/{slug?}, or /{slug?} on the document's own share host
    // The slug is cosmetic — only {document} identifies the file. It exists so
    // the link is self-describing and so link previews (WhatsApp, Slack, …) can
    // show a title, which crawlers read from the server-rendered meta tags (they
    // never get the #key). Nothing about the slug is stored.
    //
    // A document is served from one host only (see ShareLinks::viewUrl). Asked
    // for anywhere else — an old link on the main site, say — it redirects; the
    // browser carries the #key across.
    public function viewer(Request $request, Document $document, ?string $slug = null): View|RedirectResponse
    {
        $viewUrl = ShareLinks::viewUrl($document->id, $slug);

        if (parse_url($viewUrl, PHP_URL_HOST) !== $request->getHost()) {
            return redirect()->away($viewUrl);
        }

        return view('viewer', [
            'doc' => $document,
            'slugTitle' => $slug, // shown verbatim, in slug form
            'viewBase' => ShareLinks::viewUrl($document->id),
        ]);
    }

    // GET /e/{document}
    public function editor(Document $document): View
    {
        return view('editor', ['doc' => $document]);
    }

    // POST /api/documents — upload an encrypted blob
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->payloadRules(),
            'edit_auth' => ['required', 'string', 'size:64', 'regex:/^[0-9a-f]+$/'],
            'expires_in' => ['nullable', Rule::enum(Expiry::class)],
            'sensitive' => ['nullable', 'boolean'],
        ]);

        $document = Document::create([
            ...Arr::only($data, ['ciphertext', 'encrypted_view_key', 'edit_auth', 'size']),
            'id' => Document::generateId(),
            'expires_at' => ($request->enum('expires_in', Expiry::class) ?? Expiry::Month)->expiresAt(),
            'sensitive' => $request->boolean('sensitive'),
        ]);

        DailyStat::bump(
            StatCounter::Uploads,
            $document->size < StatCounter::TINY_UPLOAD_BYTES ? StatCounter::TinyUploads : null,
            ClientKind::fromRequest($request)?->uploadCounter(),
        );

        return response()->json([
            'id' => $document->id,
            'view_url' => ShareLinks::viewUrl($document->id),
        ], 201);
    }

    // GET /api/documents/{document} — ciphertext plus what the client needs to decrypt it
    public function show(Request $request, Document $document): JsonResponse
    {
        if ($document->ciphertext === null) {
            return response()->json(['error' => 'Content missing'], 404);
        }

        // Only the viewer page counts as someone opening a shared link; the
        // editor and update clients fetch the same data for other reasons.
        if (ClientKind::fromRequest($request) === ClientKind::Viewer) {
            DailyStat::bump(StatCounter::Opens);
        }

        return response()->json([
            'id' => $document->id,
            'view_url' => ShareLinks::viewUrl($document->id),
            'ciphertext' => $document->ciphertext,
            'encrypted_view_key' => $document->encrypted_view_key,
            'expires_at' => $document->expires_at?->toIso8601String(),
            'size' => $document->size,
            'sensitive' => $document->sensitive,
        ]);
    }

    // PUT /api/documents/{document} — replace content
    public function update(Request $request, Document $document): JsonResponse
    {
        $document->update($request->validate($this->payloadRules()));

        DailyStat::bump(StatCounter::Updates);

        return response()->json(['ok' => true]);
    }

    // PATCH /api/documents/{document}/expiry
    public function updateExpiry(Request $request, Document $document): JsonResponse
    {
        $request->validate(['expires_in' => ['required', Rule::enum(Expiry::class)]]);

        $document->update([
            'expires_at' => $request->enum('expires_in', Expiry::class)->expiresAt(),
        ]);

        return response()->json(['expires_at' => $document->expires_at?->toIso8601String()]);
    }

    // PATCH /api/documents/{document}/settings
    public function updateSettings(Request $request, Document $document): JsonResponse
    {
        $request->validate(['sensitive' => ['required', 'boolean']]);

        $document->update(['sensitive' => $request->boolean('sensitive')]);

        return response()->json(['sensitive' => $document->sensitive]);
    }

    // DELETE /api/documents/{document}
    public function destroy(Document $document): JsonResponse
    {
        $document->delete();

        DailyStat::bump(StatCounter::Deletes);

        return response()->json(['ok' => true]);
    }

    /**
     * The encrypted payload itself, shared by upload and replace.
     *
     * @return array<string, array<int, string|Rule>>
     */
    private function payloadRules(): array
    {
        return [
            'ciphertext' => ['required', 'string', 'max:'.self::MAX_CIPHERTEXT_CHARS],
            'encrypted_view_key' => ['required', 'string', 'max:1000'],
            'size' => ['required', 'integer', 'min:1', 'max:'.self::MAX_SIZE_BYTES],
        ];
    }
}
