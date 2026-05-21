<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'product_forecast_models',

            function (
                Blueprint $table
            ) {

                $table->id();

                $table
                    ->unsignedBigInteger(
                        'product_id'
                    );

                $table
                    ->string(
                        'product_group',
                        10
                    );

                $table
                    ->string(
                        'best_model',
                        20
                    );

                $table
                    ->string(
                        'metric_name',
                        20
                    );

                $table
                    ->decimal(
                        'metric_score',
                        10,
                        2
                    );

                $table
                    ->date(
                        'train_start_week'
                    )
                    ->nullable();

                $table
                    ->date(
                        'train_end_week'
                    )
                    ->nullable();

                $table
                    ->timestamp(
                        'trained_at'
                    );

                $table
                    ->boolean(
                        'is_active'
                    )
                    ->default(
                        true
                    );

                $table->timestamps();

                $table->unique(
                    'product_id'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'product_forecast_models'
        );
    }
};