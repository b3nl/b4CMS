<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function down(): void
    {
        // Like the table's own `dropIfExists`: a rollback after the table is gone changes nothing.
        if (!Schema::hasTable('b4cms_contents')) {
            return;
        }

        Schema::table('b4cms_contents', function (Blueprint $table): void {
            $table->dropColumn(['embedded', 'expanded_page', 'expanded_page_label']);
        });
    }

    public function up(): void
    {
        Schema::table('b4cms_contents', function (Blueprint $table): void {
            $table->boolean('embedded')->default(false);
            $table->string('expanded_page')->nullable();
            $table->string('expanded_page_label')->nullable();
        });
    }
};
