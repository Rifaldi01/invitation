<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('wedding_invitations', 'template_snapshot')) {
            Schema::table('wedding_invitations', function (Blueprint $table) {
                $table->json('template_snapshot')->nullable()->after('design_settings');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('wedding_invitations', 'template_snapshot')) {
            Schema::table('wedding_invitations', function (Blueprint $table) {
                $table->dropColumn('template_snapshot');
            });
        }
    }
};
