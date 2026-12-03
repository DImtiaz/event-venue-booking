<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 11)->index();
            $table->date('event_date')->index();
            $table->string('shift', 10);
            $table->foreignId('hall_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('guest_count');
            $table->string('event_type', 20);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->index();
            $table->string('type', 30)->index();
            $table->string('locale', 5)->default('bn');
            $table->text('message');
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('driver', 20)->default('log');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30)->index();
            $table->nullableMorphs('subject');
            $table->string('description');
            $table->json('properties')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('enquiries');
    }
};
