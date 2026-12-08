<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wedding_invitations', function (Blueprint $table) {
            if (! Schema::hasColumn('wedding_invitations', 'blocks')) {
                $table->json('blocks')->nullable()->after('sections');
            }
            if (! Schema::hasColumn('wedding_invitations', 'design_settings')) {
                $table->json('design_settings')->nullable()->after('blocks');
            }
        });

        Schema::create('cms_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 150);
            $table->string('file_type', 30)->index();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->text('alt_text')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('template_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('invitation_templates')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('schema');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['template_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_revisions');
        Schema::dropIfExists('cms_media');
        Schema::table('wedding_invitations', function (Blueprint $table) {
            if (Schema::hasColumn('wedding_invitations', 'design_settings')) {
                $table->dropColumn('design_settings');
            }
            if (Schema::hasColumn('wedding_invitations', 'blocks')) {
                $table->dropColumn('blocks');
            }
        });
    }
};
