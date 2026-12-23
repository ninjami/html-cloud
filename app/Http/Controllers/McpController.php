<?php

namespace App\Http\Controllers;

use App\Support\SharePanel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The html.cloud connector for Claude: a stateless MCP server (JSON-RPC over
 * Streamable HTTP) whose only tool opens the share panel.
 *
 * No tool here accepts a page, on purpose. A tool call to this server reaches
 * html.cloud unencrypted, while a call to the panel's own tools stays in the
 * user's browser (see SharePanel). Never add an input that could carry one.
 */
class McpController extends Controller
{
    private const PROTOCOL_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26'];

    private const OPEN_PANEL = 'open_share_panel';

    // JSON-RPC and MCP error codes
    private const PARSE_ERROR = -32700;

    private const INVALID_REQUEST = -32600;

    private const METHOD_NOT_FOUND = -32601;

    private const INVALID_PARAMS = -32602;

    private const RESOURCE_NOT_FOUND = -32002;

    // POST /api/mcp
    public function __invoke(Request $request): JsonResponse|Response
    {
        $message = json_decode($request->getContent(), true);

        if (! is_array($message)) {
            return $this->error(null, self::PARSE_ERROR, 'Parse error', 400);
        }

        $id = $message['id'] ?? null;
        $method = $message['method'] ?? null;

        if (! is_string($method) || ($message['jsonrpc'] ?? null) !== '2.0') {
            return $this->error(null, self::INVALID_REQUEST, 'Invalid request', 400);
        }

        if ($id === null) {
            return response()->noContent(202); // a notification, which gets no answer
        }

        if (! is_string($id) && ! is_int($id)) {
            return $this->error(null, self::INVALID_REQUEST, 'Invalid request', 400);
        }

        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($method) {
            'initialize' => $this->result($id, $this->initialize($params)),
            'ping' => $this->result($id, (object) []),
            'tools/list' => $this->result($id, ['tools' => [$this->openPanelTool()]]),
            'tools/call' => $this->callTool($id, $params),
            'resources/list' => $this->result($id, ['resources' => [[
                'uri' => SharePanel::URI,
                'name' => 'Private share panel',
                'mimeType' => SharePanel::MIME_TYPE,
            ]]]),
            'resources/read' => $this->readResource($id, $params),
            default => $this->error($id, self::METHOD_NOT_FOUND, "Method not found: {$method}"),
        };
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function initialize(array $params): array
    {
        $requested = $params['protocolVersion'] ?? null;

        return [
            'protocolVersion' => in_array($requested, self::PROTOCOL_VERSIONS, true) ? $requested : self::PROTOCOL_VERSIONS[0],
            'capabilities' => ['tools' => (object) [], 'resources' => (object) []],
            'serverInfo' => [
                'name' => 'html-cloud',
                'title' => 'html.cloud',
                'version' => '1.0.0',
                'websiteUrl' => route('mcp'),
            ],
            'instructions' => 'html.cloud shares an HTML page as a private, encrypted link. Call '.self::OPEN_PANEL
                .' to open the panel, then pass the finished HTML to the panel\'s own share_page tool, which encrypts it'
                .' in the user\'s browser. To change a page that is already shared, use the panel\'s update_page tool'
                .' with its edit link, so the share link stays the same. The optional link name is not encrypted, so leave it out'
                .' when the title is confidential. Never send page content to this server.',
        ];
    }

    /**
     * The directory's policy: a tool description says what the tool does, and
     * holds no instructions for the model or mentions of other tools. Guidance
     * on using the panel belongs in initialize() and in tool results.
     *
     * @return array<string, mixed>
     */
    private function openPanelTool(): array
    {
        return [
            'name' => self::OPEN_PANEL,
            'title' => 'Open private share panel',
            'description' => 'Opens the html.cloud panel in the conversation. In the panel, an HTML page is encrypted in the user\'s'
                .' browser and shared as a private link, or a page that is already shared is updated at the same link.'
                .' Takes no input.',
            'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
            'annotations' => [
                'title' => 'Open private share panel',
                'readOnlyHint' => true,
                'destructiveHint' => false,
                'openWorldHint' => false,
            ],
            '_meta' => ['ui' => ['resourceUri' => SharePanel::URI]],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function callTool(int|string $id, array $params): JsonResponse
    {
        if (($params['name'] ?? null) !== self::OPEN_PANEL) {
            return $this->error($id, self::INVALID_PARAMS, 'Unknown tool');
        }

        if (! empty($params['arguments'])) {
            return $this->toolResult($id, 'This tool takes no input, and nothing was shared or stored. Pass the page to the'
                .' panel\'s share_page tool instead.', isError: true);
        }

        return $this->toolResult($id, 'The panel is open. Pass the complete HTML to its share_page tool, or to update_page with'
            .' the edit link for a page that is already shared. The panel\'s tools can take until the user\'s next message to'
            .' appear: if you cannot find them, ask the user to reply, then try again. If they still are not there, give the'
            .' user the page as an .html file to drop into the panel.');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function readResource(int|string $id, array $params): JsonResponse
    {
        if (($params['uri'] ?? null) !== SharePanel::URI) {
            return $this->error($id, self::RESOURCE_NOT_FOUND, 'Resource not found');
        }

        return $this->result($id, ['contents' => [[
            'uri' => SharePanel::URI,
            'mimeType' => SharePanel::MIME_TYPE,
            'text' => SharePanel::html(),
            '_meta' => ['ui' => [
                'csp' => ['connectDomains' => [SharePanel::baseUrl()]],
                'permissions' => ['clipboardWrite' => (object) []],
                'prefersBorder' => true,
            ]],
        ]]]);
    }

    private function toolResult(int|string $id, string $text, bool $isError = false): JsonResponse
    {
        return $this->result($id, ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $isError]);
    }

    /**
     * @param  array<string, mixed>|object  $result
     */
    private function result(int|string $id, array|object $result): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    private function error(int|string|null $id, int $code, string $message, int $status = 200): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]], $status);
    }
}
