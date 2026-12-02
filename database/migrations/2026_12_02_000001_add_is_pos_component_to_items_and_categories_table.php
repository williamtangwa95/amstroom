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
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('is_pos_component')->default(false)->after('is_admin_item')->index();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_pos_component')->default(false)->after('is_admin_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['is_pos_component']);
            $table->dropColumn('is_pos_component');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_pos_component');
        });
    }
};
