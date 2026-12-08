<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_ships_the_owner_replace_controls_hidden(): void
    {
        $document = Document::factory()->create();

        $response = $this->get("/v/{$document->id}");

        $response->assertOk();
        $response->assertSee('id="replace-drop" class="replace-drop hidden"', false);
        $response->assertSee('id="replace-confirm" class="replace-confirm hidden"', false);
        $response->assertSee('class="hc-badge-replace hidden"', false);
    }

    public function test_viewer_offers_an_abuse_report_link_naming_the_document(): void
    {
        config(['app.abuse_email' => 'abuse@example.test']);
        $document = Document::factory()->create(['id' => 'abcd1234']);

        $response = $this->get('/v/abcd1234');

        $response->assertSee('href="mailto:abuse@example.test?subject=Abuse%20report%3A%20abcd1234"', false);
    }

    public function test_viewer_returns_410_with_the_removed_page_for_a_taken_down_document(): void
    {
        $document = Document::factory()->takenDown()->create();

        $response = $this->get("/v/{$document->id}/some-title");

        $response->assertGone();
        $response->assertSee('This page was removed');
    }

    public function test_editor_returns_410_for_a_taken_down_document(): void
    {
        $document = Document::factory()->takenDown()->create();

        $response = $this->get("/e/{$document->id}");

        $response->assertGone();
    }
}
