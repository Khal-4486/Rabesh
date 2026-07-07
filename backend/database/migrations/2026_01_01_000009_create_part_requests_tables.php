<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reverse-auction part requests (UC-07).
        Schema::create('part_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->char('vin', 17)->nullable();
            $table->string('part_name');
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->enum('status', ['open', 'fulfilled', 'expired', 'closed'])->default('open')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_request_id')->constrained('part_requests')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->enum('condition', ['new', 'used', 'refurbished'])->default('used');
            $table->string('availability')->nullable();
            $table->string('photo_path')->nullable();
            $table->enum('status', ['submitted', 'accepted', 'rejected'])->default('submitted')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bids');
        Schema::dropIfExists('part_requests');
    }
};
