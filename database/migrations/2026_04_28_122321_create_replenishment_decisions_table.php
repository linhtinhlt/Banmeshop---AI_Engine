<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReplenishmentDecisionsTable extends Migration
{
    public function up(): void
    {
        Schema::create('replenishment_decisions', function (Blueprint $table) {

            $table->id();

            $table->unsignedBigInteger('product_id');

            $table->string('product_group', 10);

            $table->date('forecast_week_start_date');

            $table->integer('opening_stock')->nullable();

            $table->integer('forecast');

            $table->decimal('safety_stock', 10, 2);

            $table->decimal('target_level', 10, 2);

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['product_id', 'forecast_week_start_date'],
                'unique_product_week'
            );

            $table->foreign('product_id')
                ->references('id')
                ->on('products')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replenishment_decisions');
    }
}