<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_no', 20)->nullable()->unique(); // set from id right after insert
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('hall_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->date('event_date')->index();
            $table->string('shift', 10);
            $table->string('event_type', 20);
            $table->unsignedInteger('guest_count');

            // Money in whole BDT. Breakdown is a snapshot so later price changes never touch old bookings.
            $table->unsignedInteger('subtotal')->default(0);
            $table->decimal('vat_percent', 5, 2)->default(0);
            $table->unsignedInteger('vat_amount')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->json('price_breakdown')->nullable();

            $table->string('status', 20)->index();
            $table->timestamp('tentative_expires_at')->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->unsignedInteger('refund_amount')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['hall_id', 'event_date']);
        });

        Schema::create('booking_addon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('price_type', 20);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });

        /*
         * Double-booking guard. One row per hall/date/shift a booking occupies.
         * active_key is 1 while the booking is tentative/confirmed and NULL once
         * cancelled/expired; NULLs never collide in a unique index, so released
         * slots can be booked again while active ones cannot.
         */
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hall_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->string('shift', 10);
            $table->unsignedTinyInteger('active_key')->nullable();
            $table->timestamps();

            $table->unique(['hall_id', 'date', 'shift', 'active_key'], 'booking_slots_active_unique');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('booking_addon');
        Schema::dropIfExists('bookings');
    }
};
