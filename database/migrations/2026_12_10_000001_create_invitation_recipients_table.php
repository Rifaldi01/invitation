<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_invitation_id')->constrained('wedding_invitations')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('token', 64)->unique();
            $table->timestamps();

            $table->index(['wedding_invitation_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_recipients');
    }
};
