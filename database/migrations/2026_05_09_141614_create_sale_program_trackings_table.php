<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_program_trackings', function (Blueprint $table) {

            $table->id();

            $table->foreignId('sale_program_id')
                ->constrained('sale_programs')
                ->onDelete('cascade');

            // tracking theo sale item
            $table->unsignedBigInteger('sale_item_id');

            $table->unsignedBigInteger('product_id');

            $table->unsignedBigInteger('wh_id')
                ->default(1);

            // snapshot
            $table->decimal('sale_price',15,2)
                ->default(0);

            $table->decimal('cost_price',15,2)
                ->default(0);

            // tồn
            $table->integer('stock_start')
                ->default(0);

            $table->integer('stock_now')
                ->default(0);

            // bán
            $table->integer('qty_sold')
                ->default(0);

            // quà đã tặng
            $table->integer('gift_qty_given')
                ->default(0);

            // tiền
            $table->decimal('revenue_sale',15,2)
                ->default(0);

            $table->decimal('capital_recovered',15,2)
                ->default(0);

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_program_trackings');
    }
};