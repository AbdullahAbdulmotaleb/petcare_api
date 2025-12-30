<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Enums\RolesEnum;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            // === CONTACT & LOCATION INFORMATION ===
            $table->string('phone')->nullable();
            $table->string('city');
            $table->string('address');
            $table->string('avatar')->nullable();

            // === TWO-FACTOR AUTHENTICATION ===
            $table->string('two_factor_code')->nullable();
            $table->timestamp('two_factor_expires_at')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->json('two_factor_backup_codes')->nullable();

            // === SECURITY & ACCESS CONTROL ===
            $table->string('role')->default(RolesEnum::OWNER->value);
            $table->boolean('is_locked')->default(false);
            $table->integer('login_attempts')->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip')->nullable();

            // === ACCOUNT DELETION & RESTORATION ===
            $table->softDeletes(); // Soft delete for 14-day restoration period
            $table->timestamp('deletion_grace_period_ends_at')->nullable();

            //indexes for performance 
            $table->index(['city', 'role']);
            $table->index('is_locked');
            $table->index('last_login_at');
            $table->index('deletion_grace_period_ends_at');

        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        DB::unprepared("
                CREATE OR REPLACE FUNCTION lowercase_users_fields() RETURNS trigger AS $$
                BEGIN
                    IF NEW.email IS NOT NULL THEN
                        NEW.email := LOWER(NEW.email);
                    END IF;
                    IF NEW.name IS NOT NULL THEN
                        NEW.name := LOWER(NEW.name);
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;
            ");
        DB::unprepared("
                CREATE TRIGGER users_lowercase
                BEFORE INSERT OR UPDATE ON users
                FOR EACH ROW EXECUTE FUNCTION lowercase_users_fields();
            ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS users_lowercase ON users;");
        DB::unprepared("DROP FUNCTION IF EXISTS lowercase_users_fields();");

        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
