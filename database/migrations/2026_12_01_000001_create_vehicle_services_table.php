<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $t->date('serviced_at');
            $t->string('description');
            $t->unsignedBigInteger('cost')->nullable()->comment('Rupiah');
            $t->date('next_service_at');
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['vehicle_id', 'serviced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_services');
    }
};
