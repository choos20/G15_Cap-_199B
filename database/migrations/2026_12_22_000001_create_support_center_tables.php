<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_routing_rules')) {
            Schema::create('support_routing_rules', function (Blueprint $table) {
                $table->id();
                $table->string('category', 80)->unique();
                $table->string('label', 120);
                $table->string('office_label', 120);
                $table->string('primary_role', 40);
                $table->foreignId('primary_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('escalation_role', 40)->nullable();
                $table->foreignId('escalation_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('reopen_window_days')->default(7);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['primary_role', 'is_active']);
            });
        }

        if (! Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_number', 32)->unique();
                $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
                $table->string('requester_name', 160);
                $table->string('requester_email', 190);
                $table->string('requester_role', 40);
                $table->string('category', 80);
                $table->string('subject', 180);
                $table->text('description');
                $table->string('status', 32)->default('assigned');
                $table->string('assigned_office', 120);
                $table->string('assigned_role', 40);
                $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('escalated_from_role', 40)->nullable();
                $table->timestamp('escalated_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamp('last_replied_at')->nullable();
                $table->timestamps();

                $table->index(['requester_id', 'status']);
                $table->index(['assigned_role', 'status']);
                $table->index(['assigned_to_user_id', 'status']);
                $table->index(['category', 'status']);
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('support_ticket_messages')) {
            Schema::create('support_ticket_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->boolean('is_internal_note')->default(false);
                $table->timestamps();

                $table->index(['ticket_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('support_ticket_attachments')) {
            Schema::create('support_ticket_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->foreignId('message_id')->nullable()->constrained('support_ticket_messages')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
                $table->string('original_name', 255);
                $table->string('stored_path', 500);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size');
                $table->timestamps();

                $table->index(['ticket_id', 'message_id']);
            });
        }

        if (! Schema::hasTable('support_ticket_status_histories')) {
            Schema::create('support_ticket_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['ticket_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('support_ticket_assignment_histories')) {
            Schema::create('support_ticket_assignment_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_role', 40)->nullable();
                $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('to_role', 40);
                $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 32)->default('auto_assigned');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['ticket_id', 'created_at']);
            });
        }

        $now = now();
        $defaults = [
            [
                'category' => 'account_login',
                'label' => 'Account and Login Issues',
                'office_label' => 'System Administrator (CELP Head)',
                'primary_role' => 'celp_head',
                'escalation_role' => 'celp_head',
                'sort_order' => 1,
            ],
            [
                'category' => 'proposal_submission_tracking',
                'label' => 'Proposal Submission and Tracking',
                'office_label' => 'CELP Secretary',
                'primary_role' => 'celp_secretary',
                'escalation_role' => 'coordinator',
                'sort_order' => 2,
            ],
            [
                'category' => 'volunteer_applications',
                'label' => 'Volunteer Applications',
                'office_label' => 'CELP Secretary',
                'primary_role' => 'celp_secretary',
                'escalation_role' => 'coordinator',
                'sort_order' => 3,
            ],
            [
                'category' => 'attendance_concerns',
                'label' => 'Attendance Concerns',
                'office_label' => 'CELP Coordinator',
                'primary_role' => 'coordinator',
                'escalation_role' => 'celp_head',
                'sort_order' => 4,
            ],
            [
                'category' => 'narrative_reports',
                'label' => 'Narrative Reports',
                'office_label' => 'CELP Secretary',
                'primary_role' => 'celp_secretary',
                'escalation_role' => 'coordinator',
                'sort_order' => 5,
            ],
            [
                'category' => 'certificates_compliance',
                'label' => 'Certificates and Compliance',
                'office_label' => 'CSA Director',
                'primary_role' => 'csa_director',
                'escalation_role' => 'csa_director',
                'sort_order' => 6,
            ],
            [
                'category' => 'system_errors_technical',
                'label' => 'System Errors and Technical Problems',
                'office_label' => 'System Administrator (CELP Head)',
                'primary_role' => 'celp_head',
                'escalation_role' => 'celp_head',
                'sort_order' => 7,
            ],
            [
                'category' => 'general_questions',
                'label' => 'General Questions and Other Concerns',
                'office_label' => 'CELP Secretary',
                'primary_role' => 'celp_secretary',
                'escalation_role' => 'coordinator',
                'sort_order' => 8,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('support_routing_rules')->updateOrInsert(
                ['category' => $row['category']],
                array_merge($row, [
                    'reopen_window_days' => 7,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_assignment_histories');
        Schema::dropIfExists('support_ticket_status_histories');
        Schema::dropIfExists('support_ticket_attachments');
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('support_routing_rules');
    }
};
