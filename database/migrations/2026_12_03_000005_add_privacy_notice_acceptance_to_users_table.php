<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('privacy_notice_required_at')->nullable()->after('must_change_password');
            $table->timestamp('privacy_notice_prelogin_shown_at')->nullable()->after('must_change_password');
            $table->foreignId('privacy_notice_prelogin_shown_by')->nullable()->after('privacy_notice_prelogin_shown_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('privacy_notice_accepted_at')->nullable()->after('privacy_notice_prelogin_shown_by');
            $table->string('privacy_notice_version', 20)->nullable()->after('privacy_notice_accepted_at');
            $table->string('privacy_notice_ip', 45)->nullable()->after('privacy_notice_version');
            $table->text('privacy_notice_user_agent')->nullable()->after('privacy_notice_ip');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('privacy_notice_prelogin_shown_by');
            $table->dropColumn([
                'privacy_notice_required_at',
                'privacy_notice_prelogin_shown_at',
                'privacy_notice_accepted_at',
                'privacy_notice_version',
                'privacy_notice_ip',
                'privacy_notice_user_agent',
            ]);
        });
    }
};
