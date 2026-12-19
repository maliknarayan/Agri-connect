<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_owner_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_category_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->text('description');
            $table->string('brand', 80)->nullable();
            $table->string('model', 80)->nullable();
            $table->decimal('price_per_day', 10, 2);
            $table->foreignId('state_id')->constrained()->restrictOnDelete();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->foreignId('taluka_id')->constrained()->restrictOnDelete();
            $table->foreignId('village_id')->constrained()->restrictOnDelete();
            $table->boolean('is_available')->default(true);
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'equipment_category_id']);
            $table->index(['equipment_owner_profile_id', 'status']);
            $table->index(['district_id', 'taluka_id']);
        });

        Schema::create('equipment_listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['equipment_listing_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_listing_images');
        Schema::dropIfExists('equipment_listings');
    }
};
