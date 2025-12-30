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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('type'); //lost or found
            $table->string('title');
            $table->string('city');
            $table->string('location_description');
            $table->json('image');
            $table->text('description');
            $table->string('species')->nullable();   // dog, cat, etc.
            $table->string('breed')->nullable();
            $table->string('sex')->nullable();

            //moderator columns
            $table->enum('moderation_status', ModerationStatusEnum::values())->default(ModerationStatusEnum::PENDING->value);
            $table->foreignId('moderator_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('moderation_reason')->nullable();
            $table->timestamp('moderation_date')->nullable();

            $table->softDeletes();
            // Escalation fields
            $table->timestamp('escalated_at')->nullable();
            $table->foreignId('escalated_to')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            //index for performance
            $table->index(['type', 'city', 'moderation_status']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
