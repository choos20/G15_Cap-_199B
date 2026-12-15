<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'mobile_number')) {
                $table->string('mobile_number', 16)->nullable()->unique()->after('email');
            }

            if (! Schema::hasColumn('users', 'mobile_number_verified_at')) {
                $table->timestamp('mobile_number_verified_at')->nullable()->after('mobile_number');
            }
        });

        if (! Schema::hasTable('mobile_number_verifications')) {
            Schema::create('mobile_number_verifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('mobile_number', 16);
                $table->string('code_hash');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('resend_available_at');
                $table->timestamps();

                $table->index(['user_id', 'expires_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_number_verifications');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'mobile_number_verified_at')) {
                $table->dropColumn('mobile_number_verified_at');
            }

            if (Schema::hasColumn('users', 'mobile_number')) {
                $table->dropUnique('users_mobile_number_unique');
                $table->dropColumn('mobile_number');
            }
        });
    }
};
