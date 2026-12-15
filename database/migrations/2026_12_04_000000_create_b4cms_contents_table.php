<?php

declare(strict_types=1);

use b4CMS\Enums\ContentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function down(): void
    {
        Schema::dropIfExists('b4cms_contents');
    }

    public function up(): void
    {
        Schema::create('b4cms_contents', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('author');
            $table->longText('body');
            $table->longText('html');
            $table->boolean('featured')->default(false);
            $table->boolean('draft')->default(false);
            $table->timestamp('published_at')->index();
            $table->timestamp('modified_at')->nullable();
            $table->string('og_image')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('source_file');
            $table->timestamps();
            $table->unsignedSmallInteger('reading_minutes')->default(1);
            $table->string('type')->default(ContentType::POST->value)->index();

            $table->index(['draft', 'published_at']);
        });
    }
};
