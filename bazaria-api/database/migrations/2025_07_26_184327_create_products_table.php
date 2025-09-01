<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->string('slug');

            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();

            $table->json('specifications')->nullable();

            $table->foreignId('spec_template_id')
                ->nullable()
                ->constrained('category_specification_templates')
                ->nullOnDelete();
            $table->unsignedSmallInteger('spec_template_version')->nullable();

            $table->decimal('weight', 10, 3)->nullable();
            $table->json('dimensions')->nullable();


            $table->string('status', 32)->default('inactive');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);


            $table->unsignedBigInteger('views_count')->default(0);
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);

            $table->timestamps();
            $table->softDeletes();


            $table->unique(['vendor_id', 'slug']);
            $table->index('vendor_id');
            $table->index('category_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
