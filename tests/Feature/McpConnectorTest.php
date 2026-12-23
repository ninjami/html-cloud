<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The Claude connector. Its server must never have a way to receive a page:
 * the page goes to the panel in the user's browser, which encrypts it.
 */
class McpConnectorTest extends TestCase
{
    use RefreshDatabase;

    private const PANEL = 'ui://html-cloud/share-panel.html';

    /**
     * @param  array<string, mixed>  $params
     */
    private function rpc(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);
    }

    public function test_initialize_agrees_to_a_supported_protocol_version(): void
    {
        $this->rpc('initialize', ['protocolVersion' => '2025-06-18'])
            ->assertOk()
            ->assertJsonPath('id', 1)
            ->assertJsonPath('result.protocolVersion', '2025-06-18')
            ->assertJsonPath('result.serverInfo.title', 'html.cloud');
    }

    public function test_initialize_offers_the_latest_version_when_the_requested_one_is_unknown(): void
    {
        $this->rpc('initialize', ['protocolVersion' => '1999-01-01'])
            ->assertJsonPath('result.protocolVersion', '2025-11-25');
    }

    public function test_the_only_server_tool_opens_the_panel_and_has_no_input(): void
    {
        $response = $this->rpc('tools/list');

        $response->assertJsonCount(1, 'result.tools');
        $response->assertJsonPath('result.tools.0.name', 'open_share_panel');
        $response->assertJsonPath('result.tools.0._meta.ui.resourceUri', self::PANEL);
        $this->assertDoesNotMatchRegularExpression(
            '/share_page|update_page|do not|never|must/i',
            $response->json('result.tools.0.description'),
            'The directory does not allow instructions or other tools in a tool description.',
        );
        $response->assertSee('"inputSchema":{"type":"object","properties":{},"additionalProperties":false}', false);
    }

    public function test_opening_the_panel_succeeds(): void
    {
        $this->rpc('tools/call', ['name' => 'open_share_panel', 'arguments' => []])
            ->assertJsonPath('result.isError', false);
    }

    public function test_a_page_sent_to_the_server_is_refused_and_not_stored(): void
    {
        $response = $this->rpc('tools/call', ['name' => 'open_share_panel', 'arguments' => ['html' => '<h1>SECRET</h1>']]);

        $response->assertJsonPath('result.isError', true);
        $response->assertDontSee('SECRET');
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_the_panel_is_self_contained_and_may_only_connect_to_the_site(): void
    {
        config(['app.url' => 'https://html.test']);

        $response = $this->rpc('resources/read', ['uri' => self::PANEL]);

        $response->assertJsonPath('result.contents.0.mimeType', 'text/html;profile=mcp-app');
        $response->assertJsonPath('result.contents.0._meta.ui.csp', ['connectDomains' => ['https://html.test']]);

        $html = $response->json('result.contents.0.text');
        $this->assertStringContainsString('data-base-url="https://html.test"', $html);
        $this->assertDoesNotMatchRegularExpression('/^(import|export) /m', $html);
        $this->assertDoesNotMatchRegularExpression('/<(script|link|img|iframe)[^>]+(src|href)=/i', $html);
        $this->assertSame(1, substr_count($html, '</script>'));
        foreach (['encryptBytes', 'shareDocument', 'pageTask', 'callPanelTool'] as $function) {
            $this->assertSame(1, preg_match_all("/^(async )?function {$function}\(/m", $html), "{$function} is missing or duplicated");
        }
    }

    public function test_a_notification_gets_an_empty_202(): void
    {
        $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])
            ->assertAccepted()
            ->assertContent('');
    }

    public function test_unknown_methods_tools_and_resources_return_json_rpc_errors(): void
    {
        $this->rpc('server/discover')->assertJsonPath('error.code', -32601);
        $this->rpc('tools/call', ['name' => 'nope'])->assertJsonPath('error.code', -32602);
        $this->rpc('resources/read', ['uri' => 'ui://nope'])->assertJsonPath('error.code', -32002);
    }

    public function test_malformed_requests_return_400(): void
    {
        $this->call('POST', '/api/mcp', content: 'not json')
            ->assertBadRequest()
            ->assertJsonPath('error.code', -32700);

        $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => ['x'], 'method' => 'ping'])
            ->assertBadRequest()
            ->assertJsonPath('error.code', -32600);
    }

    public function test_the_panel_can_upload_from_claudes_sandbox(): void
    {
        $this->call('OPTIONS', '/api/documents', server: [
            'HTTP_ORIGIN' => 'https://abc.claudemcpcontent.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'PUT',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,x-html-cloud-client',
        ])->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_the_mcp_page_links_to_the_directory_listing_and_gives_the_connector_url(): void
    {
        config(['app.url' => 'https://html.test']);

        $response = $this->get('/mcp');

        $response->assertSee('href="https://claude.ai/directory/connectors/html-cloud"', false);
        $response->assertSee('<code>https://html.test/api/mcp</code>', false);
        $response->assertSeeInOrder(['Add to Claude', 'How to use it', 'Claude Desktop extension'], false);
    }
}
