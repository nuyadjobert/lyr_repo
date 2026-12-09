
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add readable custom IDs to categories.
        Schema::table('categories', function (Blueprint $table) {
            $table->string('category_code', 30)
                ->nullable()
                ->unique();
        });

        // Add readable custom IDs to products.
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_code', 30)
                ->nullable()
                ->unique();
        });

        // Store the last generated sequence number
        // separately for each record type.
        Schema::create('id_code_sequences', function (Blueprint $table) {
            $table->string('entity_type', 50)->primary();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('id_code_sequences');

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['product_code']);
            $table->dropColumn('product_code');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['category_code']);
            $table->dropColumn('category_code');
        });
    }
};
