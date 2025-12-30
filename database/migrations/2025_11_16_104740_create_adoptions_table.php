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
        Schema::create('adoptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('pet_id')->constrained()->onDelete('cascade');

            //moderator columns
            $table->enum('moderation_status', ModerationStatusEnum::values())->default(ModerationStatusEnum::PENDING->value);
            $table->foreignId('moderator_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('moderation_reason')->nullable();
            $table->timestamp('moderation_date')->nullable();
            // Escalation fields
            $table->timestamp('escalated_at')->nullable();
            $table->foreignId('escalated_to')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title');
            $table->text('requirements')->nullable();
            $table->softDeletes();

            $table->timestamps();

            //index for performance
            $table->index('moderation_status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adoptions');
    }
};
