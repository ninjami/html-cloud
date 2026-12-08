<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // Set by `documents:takedown` when a share is removed for abuse. The
            // row stays as a tombstone (content wiped) so the link answers 410
            // "removed" instead of looking like an ordinary expired file.
            $table->timestamp('taken_down_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('taken_down_at');
        });
    }
};
