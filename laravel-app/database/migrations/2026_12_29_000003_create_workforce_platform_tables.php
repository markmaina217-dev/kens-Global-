<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->boolean('is_external')->default(false);
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('module')->index();
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('job_title')->nullable();
            $table->string('department')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('worker_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality')->nullable();
            $table->string('country_of_residence', 2)->nullable();
            $table->string('phone')->nullable();
            $table->text('next_of_kin_name')->nullable();
            $table->text('next_of_kin_phone')->nullable();
            $table->text('passport_number')->nullable();
            $table->date('passport_expires_at')->nullable();
            $table->text('education')->nullable();
            $table->json('skills')->nullable();
            $table->json('experience')->nullable();
            $table->json('languages')->nullable();
            $table->unsignedTinyInteger('completion_percent')->default(0);
            $table->string('status')->default('registered')->index();
            $table->timestamps();
        });

        Schema::create('employer_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('company_name');
            $table->string('registration_number')->nullable()->unique();
            $table->string('country', 2)->nullable();
            $table->string('address')->nullable();
            $table->string('website')->nullable();
            $table->string('industry')->nullable();
            $table->text('description')->nullable();
            $table->string('verification_status')->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('employer_staff', function (Blueprint $table): void {
            $table->foreignId('employer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('position')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->primary(['employer_profile_id', 'user_id']);
        });

        Schema::create('employer_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('type')->index();
            $table->string('original_name');
            $table->string('private_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->string('verification_status')->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('recruitment_partners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('organization_name');
            $table->string('country', 2)->nullable();
            $table->string('license_number')->nullable();
            $table->string('verification_status')->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('job_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('title');
            $table->text('description');
            $table->json('requirements')->nullable();
            $table->unsignedInteger('workers_needed')->default(1);
            $table->string('country', 2);
            $table->string('location')->nullable();
            $table->decimal('salary_min', 14, 2)->nullable();
            $table->decimal('salary_max', 14, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->unsignedSmallInteger('contract_months')->nullable();
            $table->json('benefits')->nullable();
            $table->date('preferred_deployment_date')->nullable();
            $table->string('status')->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('registered')->index();
            $table->text('candidate_note')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['job_request_id', 'worker_user_id']);
        });

        Schema::create('candidate_shortlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique('job_application_id');
        });

        Schema::create('interviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scheduled_by')->constrained('users');
            $table->timestamp('scheduled_at');
            $table->string('timezone')->default('UTC');
            $table->string('format')->default('video');
            $table->string('location')->nullable();
            $table->string('status')->default('scheduled')->index();
            $table->text('feedback')->nullable();
            $table->timestamps();
        });

        Schema::create('employment_offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issued_by')->constrained('users');
            $table->decimal('salary', 14, 2);
            $table->string('currency', 3);
            $table->unsignedSmallInteger('contract_months')->nullable();
            $table->json('terms')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('status')->default('issued')->index();
            $table->timestamps();
        });

        Schema::create('employment_contracts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employment_offer_id')->constrained()->cascadeOnDelete();
            $table->string('private_path');
            $table->string('status')->default('pending_signature')->index();
            $table->timestamp('signed_at')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('worker_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('type')->index();
            $table->string('original_name');
            $table->string('private_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->date('expires_at')->nullable()->index();
            $table->string('verification_status')->default('pending')->index();
            $table->timestamps();
        });

        Schema::create('document_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('verified_by')->constrained('users');
            $table->string('result');
            $table->text('notes')->nullable();
            $table->timestamp('verified_at');
            $table->timestamps();
        });

        Schema::create('deployment_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('employer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employment_contract_id')->nullable()->constrained()->nullOnDelete();
            $table->string('destination_country', 2);
            $table->string('status')->default('selected')->index();
            $table->date('medical_date')->nullable();
            $table->date('police_clearance_date')->nullable();
            $table->date('visa_submitted_at')->nullable();
            $table->date('visa_approved_at')->nullable();
            $table->date('flight_date')->nullable();
            $table->date('arrival_date')->nullable();
            $table->foreignId('managed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('deployment_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deployment_record_id')->constrained()->cascadeOnDelete();
            $table->string('previous_status')->nullable();
            $table->string('new_status');
            $table->foreignId('changed_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('worker_challenges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('employer_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('deployment_record_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category')->index();
            $table->string('urgency')->default('medium')->index();
            $table->text('description');
            $table->date('incident_date')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('preferred_contact')->nullable();
            $table->text('latitude')->nullable();
            $table->text('longitude')->nullable();
            $table->boolean('location_consent')->default(false);
            $table->string('status')->default('new')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('challenge_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('private_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('challenge_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->timestamp('unassigned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('challenge_followups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('kind')->default('note');
            $table->text('content');
            $table->boolean('worker_visible')->default(false);
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamps();
        });

        Schema::create('challenge_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users');
            $table->text('body');
            $table->boolean('worker_visible')->default(true);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('challenge_escalations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('worker_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('target_organization');
            $table->text('summary');
            $table->string('status')->default('pending');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('number')->unique();
            $table->string('currency', 3);
            $table->decimal('amount', 14, 2);
            $table->string('status')->default('pending')->index();
            $table->date('due_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users');
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3);
            $table->string('method')->nullable();
            $table->string('transaction_reference')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table): void {
            $table->char('code', 2)->primary();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('currencies', function (Blueprint $table): void {
            $table->char('code', 3)->primary();
            $table->string('name');
            $table->string('symbol', 8)->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('languages', function (Blueprint $table): void {
            $table->string('code', 10)->primary();
            $table->string('name');
            $table->boolean('is_active')->default(true);
        });

        Schema::create('consent_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('consent_type');
            $table->string('document_version');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'consent_type']);
        });

        Schema::create('data_access_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resource_type')->index();
            $table->unsignedBigInteger('resource_id');
            $table->string('purpose')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('accessed_at')->useCurrent();
            $table->index(['resource_type', 'resource_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'data_access_logs', 'consent_records', 'languages', 'currencies', 'countries',
            'system_settings', 'audit_logs', 'notifications', 'payments', 'invoices',
            'challenge_escalations', 'challenge_messages', 'challenge_followups', 'challenge_assignments',
            'challenge_evidence', 'worker_challenges', 'deployment_status_history', 'deployment_records',
            'document_verifications', 'worker_documents', 'employment_contracts', 'employment_offers',
            'interviews', 'candidate_shortlists', 'job_applications', 'job_requests', 'recruitment_partners',
            'employer_documents', 'employer_staff', 'employer_profiles', 'worker_profiles', 'staff_profiles', 'user_roles',
            'role_permissions', 'permissions', 'roles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
