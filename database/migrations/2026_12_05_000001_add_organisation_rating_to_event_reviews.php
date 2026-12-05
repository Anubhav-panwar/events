<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('organisation_rating')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_reviews', function (Blueprint $table) {
            $table->dropColumn('organisation_rating');
        });
    }
};
