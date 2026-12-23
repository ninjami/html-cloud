<?php

namespace App\Support;

/**
 * The panel the Claude connector opens in a conversation (an MCP App). It runs
 * in the user's browser: Claude hands the page to a tool inside the panel,
 * which encrypts it there and uploads only ciphertext.
 *
 * Its script is inlined from the same source files the site, the CLI and the
 * extension use, so the panel has no build step and loads no other files.
 */
class SharePanel
{
    public const URI = 'ui://html-cloud/share-panel.html';

    public const MIME_TYPE = 'text/html;profile=mcp-app';

    /**
     * In dependency order: each file may only use names from the ones above it.
     *
     * @var list<string>
     */
    private const SCRIPTS = [
        'cli/crypto.js',
        'cli/share-core.js',
        'resources/js/share-panel-tools.js',
        'resources/js/share-panel.js',
    ];

    public static function baseUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public static function html(): string
    {
        return view('share-panel', [
            'baseUrl' => self::baseUrl(),
            'script' => self::script(),
        ])->render();
    }

    /**
     * The files as one module: without their imports and exports they share a
     * single scope.
     */
    private static function script(): string
    {
        return collect(self::SCRIPTS)
            ->map(fn (string $path) => file_get_contents(base_path($path)))
            ->map(fn (string $source) => preg_replace(
                ['/^import \{[^}]*\} from \'[^\']+\';$/m', '/^export /m'],
                '',
                $source,
            ))
            ->implode("\n");
    }
}
