<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiences', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('company');
            $t->string('location')->nullable();
            $t->string('start_label');
            $t->string('end_label')->nullable();
            $t->text('highlights')->nullable();
            $t->boolean('is_visible')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('summary');
            $t->text('details')->nullable();
            $t->string('url')->nullable();
            $t->string('tags')->nullable();
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('category');
            $t->string('name');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('credentials', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('issuer')->nullable();
            $t->string('date_label')->nullable();
            $t->string('url')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body');
            $t->boolean('is_published')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('name', 100)->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'posts', 'credentials', 'skills', 'projects', 'experiences'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
