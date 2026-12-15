<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function down(): void
    {
        Schema::dropIfExists('b4cms_post_tag');
    }

    public function up(): void
    {
        Schema::create('b4cms_post_tag', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('b4cms_contents')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('b4cms_tags')->cascadeOnDelete();

            $table->primary(['post_id', 'tag_id']);
        });
    }
};
