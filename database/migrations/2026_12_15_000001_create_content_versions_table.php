<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The editable store texts, one row per saved version (docs/15-pre-launch.md, part 13, D-335).
 * Version 1 of every page is today's text, so the store looks the same after this runs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_versions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40);
            $table->unsignedInteger('version');
            $table->json('body');
            // Empty for version 1, which no one saved from the panel.
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->unsignedInteger('restored_from')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['key', 'version']);
        });

        $now = now();
        foreach (require database_path('content/defaults.php') as $key => $body) {
            DB::table('content_versions')->insert([
                'key' => $key,
                'version' => 1,
                'body' => json_encode($body, JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_versions');
    }
};
