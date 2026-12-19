<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produce_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_category_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->text('description');
            $table->string('unit', 20);
            $table->decimal('price_per_unit', 10, 2);
            $table->decimal('available_quantity', 10, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'product_category_id']);
            $table->index(['farmer_profile_id', 'status']);
            $table->index('farm_id');
        });

        Schema::create('produce_listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produce_listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['produce_listing_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produce_listing_images');
        Schema::dropIfExists('produce_listings');
    }
};
