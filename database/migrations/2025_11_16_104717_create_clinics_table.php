<?php

use App\Enums\ModerationStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('description');
            $table->string('years_of_experience')->nullable();
            $table->string('phone')->unique();
            $table->string('city');
            $table->string('address');
            $table->string('google_maps_link')->nullable();
            $table->json('work_hours')->nullable();
            $table->json('services');
            $table->json('image')->nullable();

            //moderator columns
            $table->enum('moderation_status', [ModerationStatusEnum::values()])->default(ModerationStatusEnum::PENDING->value);
            $table->foreignId('moderator_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('moderation_reason')->nullable();
            $table->timestamp('moderation_date')->nullable();

            // Escalation fields
            $table->timestamp('escalated_at')->nullable();
            $table->foreignId('escalated_to')->nullable()->constrained('users')->nullOnDelete();

            $table->softDeletes();
            $table->timestamps();

            //index for performance
            $table->index('user_id');
            $table->index('moderation_status');
            $table->index('moderator_id');
            $table->index('escalated_to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
