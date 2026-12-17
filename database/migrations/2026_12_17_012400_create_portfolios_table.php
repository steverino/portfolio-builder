<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('slug', 160)->unique();
            $table->string('display_name', 100);
            $table->string('headline', 250)->nullable();
            $table->text('about')->nullable();
            $table->string('location', 100)->nullable();
            $table->string('availability', 200)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('resume_path')->nullable();
            $table->string('template', 50)->default('classic');
            $table->string('status', 20)->default('draft');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolios');
    }
};
