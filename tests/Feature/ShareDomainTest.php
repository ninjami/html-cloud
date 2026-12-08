<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The site with VIEW_DOMAIN set: shares are served from their own hosts on
 * shares.test, and html.test keeps everything else.
 */
class ShareDomainTest extends TestCase
{
    use RefreshDatabase;

    private const ENVIRONMENT = ['VIEW_DOMAIN' => 'shares.test'];

    /** @var array<string, string|null> */
    private array $originalEnvironment = [];

    /**
     * Routes are registered from the environment while the application boots,
     * so the share domain has to be in place before that.
     */
    protected function setUp(): void
    {
        foreach (self::ENVIRONMENT as $name => $value) {
            $this->originalEnvironment[$name] = $_ENV[$name] ?? null;
            $_ENV[$name] = $_SERVER[$name] = $value;
        }

        parent::setUp();

        config(['app.url' => 'http://html.test']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ($this->originalEnvironment as $name => $value) {
            if ($value === null) {
                unset($_ENV[$name], $_SERVER[$name]);
            } else {
                $_ENV[$name] = $_SERVER[$name] = $value;
            }
        }
    }

    public function test_share_host_renders_the_viewer_for_its_document(): void
    {
        Document::factory()->create(['id' => 'abcd123456']);

        $response = $this->get('http://abcd123456.shares.test/q3-report');

        $response->assertOk();
        $response->assertSee('window.__DOC_ID__ = "abcd123456";', false);
        $response->assertSee('window.__VIEW_BASE__ = "http:\/\/abcd123456.shares.test";', false);
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_share_host_links_back_to_the_main_site(): void
    {
        Document::factory()->create(['id' => 'abcd123456']);

        $response = $this->get('http://abcd123456.shares.test');

        $response->assertSee('href="http://html.test/uploads"', false);
        $response->assertSee('href="http://html.test/" class="error-link"', false);
    }

    public function test_old_link_on_the_main_site_redirects_to_the_share_host(): void
    {
        Document::factory()->create(['id' => 'abcd123456']);

        $response = $this->get('http://html.test/v/abcd123456/q3-report');

        $response->assertRedirect('http://abcd123456.shares.test/q3-report');
    }

    public function test_mixed_case_document_is_served_from_the_share_domain_apex(): void
    {
        Document::factory()->create(['id' => 'AbC123xy']);

        $this->get('http://html.test/v/AbC123xy/q3-report')
            ->assertRedirect('http://shares.test/v/AbC123xy/q3-report');

        $this->get('http://shares.test/v/AbC123xy/q3-report')
            ->assertOk()
            ->assertSee('window.__DOC_ID__ = "AbC123xy";', false);
    }

    public function test_apex_path_for_a_lowercase_document_redirects_to_its_own_host(): void
    {
        Document::factory()->create(['id' => 'abcd123456']);

        $response = $this->get('http://shares.test/v/abcd123456');

        $response->assertRedirect('http://abcd123456.shares.test');
    }

    public function test_share_hosts_serve_none_of_the_main_site_pages(): void
    {
        Document::factory()->create(['id' => 'abcd123456']);

        $this->get('http://abcd123456.shares.test/vs/codepen')->assertNotFound();
        $this->get('http://abcd123456.shares.test/e/abcd123456')->assertNotFound();
        $this->get('http://shares.test/security')->assertNotFound();
        $this->get('http://shares.test/')->assertRedirect('http://html.test/');
    }

    public function test_main_site_pages_still_render_on_the_main_host(): void
    {
        $this->get('http://html.test/security')->assertOk();
    }

    public function test_api_answers_on_a_share_host_so_the_viewer_can_fetch_same_origin(): void
    {
        Document::factory()->create(['id' => 'abcd123456']);

        $response = $this->getJson('http://abcd123456.shares.test/api/documents/abcd123456');

        $response->assertOk();
        $response->assertJsonPath('view_url', 'http://abcd123456.shares.test');
    }

    public function test_upload_returns_the_new_document_s_own_host_as_its_view_url(): void
    {
        $response = $this->postJson('http://html.test/api/documents', [
            'ciphertext' => 'ZmFrZQ==',
            'encrypted_view_key' => 'ZmFrZQ==',
            'edit_auth' => str_repeat('b', 64),
            'size' => 42,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('view_url', "http://{$response->json('id')}.shares.test");
    }

    public function test_unknown_share_host_returns_404_with_the_gone_page(): void
    {
        $response = $this->get('http://nosuchdoc1.shares.test/q3-report');

        $response->assertNotFound();
        $response->assertSee('This file is gone');
        $response->assertSee('href="http://html.test/" class="error-link"', false);
    }

    public function test_taken_down_document_returns_410_on_its_share_host(): void
    {
        Document::factory()->takenDown()->create(['id' => 'abcd123456']);

        $response = $this->get('http://abcd123456.shares.test');

        $response->assertGone();
        $response->assertSee('This page was removed');
    }
}
