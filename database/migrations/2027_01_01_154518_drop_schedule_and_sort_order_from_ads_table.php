<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('ads', 'sort_order')) {
            Schema::table('ads', function (Blueprint $table) {
                $table->dropIndex(['is_active', 'sort_order']);
                $table->dropColumn(['starts_at', 'ends_at', 'sort_order']);
            });
        }

        $hasActiveIndex = collect(Schema::getIndexes('ads'))
            ->contains(fn (array $index): bool => $index['name'] === 'ads_is_active_index');

        if (! $hasActiveIndex) {
            Schema::table('ads', function (Blueprint $table) {
                $table->index('is_active');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->unsignedInteger('sort_order')->default(0);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->index(['is_active', 'sort_order']);
        });
    }
};
