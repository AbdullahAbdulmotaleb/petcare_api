<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            $table->string('name');
            $table->string('species');
            $table->string('breed')->nullable();
            $table->string('sex')->nullable();
            $table->string('age')->nullable();
            $table->string('size')->nullable();
            $table->string('color')->nullable();
            $table->string('health_status')->nullable();

            $table->boolean('vaccinated')->default(false);
            $table->boolean('neutered')->default(false);
            $table->boolean('good_with_kids')->default(false);
            $table->boolean('good_with_pets')->default(false);

            $table->text('description')->nullable();
            $table->json('images')->nullable();

            //$table->string('status')->default('available');
            $table->softDeletes();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
