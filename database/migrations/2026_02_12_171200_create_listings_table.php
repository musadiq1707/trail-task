<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->decimal('base_price_per_night', 10, 2);
            $table->decimal('weekend_price_per_night', 10, 2);
            $table->decimal('cleaning_fee', 10, 2);
            $table->decimal('security_deposit', 10, 2);
            $table->unsignedInteger('min_nights');
            $table->unsignedInteger('max_guests');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
