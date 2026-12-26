<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            $table->softDeletes();
            $table->index(['status', 'issue_date']);
        });

        Schema::table('quote_items', function (Blueprint $table): void {
            $table->index(['quote_id', 'position']);
        });

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->index(['type', 'created_at']);
        });

        Schema::table('testimonials', function (Blueprint $table): void {
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table): void {
            $table->dropIndex(['status', 'created_at']);
        });

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropIndex(['type', 'created_at']);
        });

        Schema::table('quote_items', function (Blueprint $table): void {
            $table->dropIndex(['quote_id', 'position']);
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->dropIndex(['status', 'issue_date']);
            $table->dropSoftDeletes();
        });
    }
};
