<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_drafts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('agency_id')->constrained('travel_agencies')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('offer_id');
            $table->unsignedTinyInteger('current_step')->default(0);
            $table->json('offer_data');
            $table->json('search_context')->nullable();
            $table->json('passengers')->nullable();
            $table->json('selected_services')->nullable();
            $table->json('selected_seats')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['agency_id', 'created_at']);
            $table->index(['created_by', 'updated_at']);
            $table->index('offer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_drafts');
    }
};
