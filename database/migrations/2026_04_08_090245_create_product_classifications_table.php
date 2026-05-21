<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductClassificationsTable extends Migration
{
    public function up()
    {
        Schema::create('product_classifications', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('product_id');

            $table->char('abc_class', 1);
            $table->char('xyz_class', 1);

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('product_id');

            $table->foreign('product_id')
                  ->references('id')
                  ->on('products')
                  ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_classifications');
    }
}