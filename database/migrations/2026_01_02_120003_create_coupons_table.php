<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('type', 20); // percent|fixed
            $table->decimal('value', 12, 2);
            $table->decimal('min_price', 12, 2)->default(0);
            $table->unsignedBigInteger('course_id')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // courses table is worker 1's migration (1100xx); add the FK only when it exists.
            if (Schema::hasTable('courses')) {
                $table->foreign('course_id')->references('id')->on('courses')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
