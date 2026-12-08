<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TakeDownDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_takedown_wipes_the_content_and_marks_the_document_removed(): void
    {
        $this->travelTo('2026-12-08 12:00:00');
        $document = Document::factory()->create(['id' => 'abcd1234']);

        $this->artisan('documents:takedown', ['document' => 'abcd1234'])
            ->expectsOutputToContain('Document abcd1234 taken down')
            ->assertSuccessful();

        $document->refresh();
        $this->assertNull($document->ciphertext);
        $this->assertSame('', $document->encrypted_view_key);
        $this->assertSame('2026-12-08 12:00:00', $document->taken_down_at->toDateTimeString());
    }

    public function test_takedown_accepts_a_pasted_share_link(): void
    {
        $document = Document::factory()->create(['id' => 'abcd1234']);

        $this->artisan('documents:takedown', ['document' => 'https://html.cloud/v/abcd1234/some-title'])
            ->assertSuccessful();

        $this->assertTrue($document->refresh()->isTakenDown());
    }

    public function test_takedown_fails_for_an_unknown_document(): void
    {
        $this->artisan('documents:takedown', ['document' => 'missing1'])
            ->expectsOutputToContain('No document with ID missing1')
            ->assertFailed();
    }

    public function test_takedown_leaves_an_already_removed_document_unchanged(): void
    {
        $this->travelTo('2026-12-01 09:00:00');
        $document = Document::factory()->takenDown()->create(['id' => 'abcd1234']);
        $this->travelTo('2026-12-08 12:00:00');

        $this->artisan('documents:takedown', ['document' => 'abcd1234'])
            ->expectsOutputToContain('already taken down on 2026-12-01 09:00:00')
            ->assertSuccessful();

        $this->assertSame('2026-12-01 09:00:00', $document->refresh()->taken_down_at->toDateTimeString());
    }
}
