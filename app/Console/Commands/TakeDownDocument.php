<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('documents:takedown {document : The document ID, or its share link}')]
#[Description('Remove a share for abuse: wipes its content and makes the link answer 410, edit key included')]
class TakeDownDocument extends Command
{
    public function handle(): int
    {
        $id = $this->documentId($this->argument('document'));
        $document = Document::find($id);

        if ($document === null) {
            $this->error("No document with ID {$id}. It may have expired or been deleted already.");

            return self::FAILURE;
        }

        if ($document->isTakenDown()) {
            $this->info("Document {$id} was already taken down on {$document->taken_down_at->toDateTimeString()}.");

            return self::SUCCESS;
        }

        $document->takeDown();

        $this->info("Document {$id} taken down. Its link now shows the removed page.");

        return self::SUCCESS;
    }

    /**
     * Accepts a bare ID or a pasted /v/{id}/{slug} or /e/{id} link.
     */
    private function documentId(string $input): string
    {
        return preg_match('#/[ve]/([A-Za-z0-9]+)#', $input, $matches) === 1 ? $matches[1] : trim($input);
    }
}
