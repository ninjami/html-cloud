<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class McpPrivacyPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The plugin listing links here, so the page must cover the plugin and
     * disclose the one value that leaves the computer unencrypted.
     */
    public function test_privacy_policy_covers_the_plugin_and_the_unencrypted_link_name(): void
    {
        $response = $this->get('/mcp-privacy');

        $response->assertOk();
        $response->assertSee('The html.cloud plugin for Claude', false);
        $response->assertSee('<code>html-cloud</code> command-line tool', false);
        $response->assertSee('this name is not encrypted', false);
    }

    /**
     * The connector's listing links here too. Its links, keys included, end up
     * in the conversation, which the policy has to say.
     */
    public function test_privacy_policy_covers_the_connector_and_what_claude_sees(): void
    {
        $response = $this->get('/mcp-privacy');

        $response->assertSee('The connector for Claude', false);
        $response->assertSee('Those links contain the keys', false);
    }
}
