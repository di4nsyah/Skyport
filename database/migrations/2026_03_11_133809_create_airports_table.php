<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('iata_code', 3)->nullable()->index();
            $table->string('icao_code', 10)->nullable()->unique()->index();
            $table->string('country', 100)->nullable()->index();
            $table->string('city', 100)->nullable();
            $table->string('continent', 2)->nullable()->index();
            $table->string('type', 30)->default('airport')->index();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 11, 6)->nullable();
            $table->integer('elevation_ft')->nullable();
            $table->integer('runways')->nullable();
            $table->string('wikipedia_link')->nullable();
            $table->string('home_link')->nullable();
            $table->timestamps();
 
            // Spatial index for bounding box queries
            $table->index(['latitude', 'longitude']);
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('airports');
    }
};