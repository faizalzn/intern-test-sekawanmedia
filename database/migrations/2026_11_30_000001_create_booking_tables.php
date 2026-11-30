<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->enum('type', ['pusat', 'cabang', 'tambang']);
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->enum('role', ['admin', 'approver'])->default('approver')->after('email');
            $t->string('position')->nullable()->after('role');
            $t->foreignId('region_id')->nullable()->after('position')->constrained();
        });

        Schema::create('vehicles', function (Blueprint $t) {
            $t->id();
            $t->string('plate_number')->unique();
            $t->string('name');
            $t->enum('type', ['angkutan_orang', 'angkutan_barang']);
            $t->enum('ownership', ['milik', 'sewa']);
            $t->string('rental_company')->nullable();
            $t->foreignId('region_id')->constrained();
            $t->decimal('fuel_ratio', 5, 2)->comment('km per liter');
            $t->date('last_service_at')->nullable();
            $t->date('next_service_at')->nullable();
            $t->timestamps();
        });

        Schema::create('drivers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->foreignId('region_id')->constrained();
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('vehicle_id')->constrained();
            $t->foreignId('driver_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('employee_name');
            $t->string('purpose');
            $t->string('destination');
            $t->dateTime('start_at');
            $t->dateTime('end_at');
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->unsignedInteger('distance_km')->nullable();
            $t->decimal('fuel_liters', 8, 2)->nullable();
            $t->timestamps();
            $t->index(['status', 'start_at']);
        });

        Schema::create('booking_approvals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('approver_id')->constrained('users');
            $t->unsignedTinyInteger('level');
            $t->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $t->string('note')->nullable();
            $t->timestamp('acted_at')->nullable();
            $t->timestamps();
            $t->unique(['booking_id', 'level']);
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action');
            $t->text('description');
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'booking_approvals', 'bookings', 'drivers', 'vehicles'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('region_id'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'position']));
        Schema::dropIfExists('regions');
    }
};
