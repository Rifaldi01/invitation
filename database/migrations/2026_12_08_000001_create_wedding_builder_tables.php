<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->index();
            $table->string('status')->default('active')->index();
        });

        // Demo accounts are created automatically when this migration runs.
        // insertOrIgnore keeps existing accounts intact on deployments/retries.
        $now = now();
        DB::table('users')->insertOrIgnore([
            [
                'name' => 'Admin Master',
                'email' => 'adminmaster@invitation.test',
                'email_verified_at' => $now,
                'password' => Hash::make('Master123!'),
                'role' => 'admin_master',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Administrator',
                'email' => 'admin@invitation.test',
                'email_verified_at' => $now,
                'password' => Hash::make('Admin123!'),
                'role' => 'admin',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Demo User',
                'email' => 'user@invitation.test',
                'email_verified_at' => $now,
                'password' => Hash::make('User123!'),
                'role' => 'user',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedInteger('duration_days')->default(7);
            $table->unsignedSmallInteger('duration_months')->default(0);
            $table->unsignedInteger('template_limit')->default(3);
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('premium_templates')->default(false);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('invitation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category')->default('classic');
            $table->string('thumbnail')->nullable();
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_published')->default(false);
            $table->json('schema');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('wedding_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('invitation_templates')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('groom_name');
            $table->string('bride_name');
            $table->string('title')->nullable();
            $table->json('content')->nullable();
            $table->json('sections')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('subscription_plans');
            $table->string('status')->default('active')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('payment_reference')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('wedding_invitations');
        Schema::dropIfExists('invitation_templates');
        Schema::dropIfExists('subscription_plans');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status']);
        });
    }
};
