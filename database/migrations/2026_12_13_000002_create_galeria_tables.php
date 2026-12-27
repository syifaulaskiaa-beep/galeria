<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('medium', 40);
            $table->unsignedSmallInteger('year');
            $table->string('dimensions', 60)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedTinyInteger('palette')->default(1); // ilustrasi bawaan jika belum ada foto
            $table->unsignedBigInteger('starting_price');
            $table->unsignedBigInteger('reserve_price');
            $table->string('status', 20)->default('submitted')->index(); // submitted, approved, rejected, in_lot, sold, unsold
            $table->text('curator_note')->nullable();
            $table->foreignId('curated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('auction_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('preview_at')->nullable();
            $table->dateTime('starts_at');
            $table->string('status', 20)->default('draft')->index(); // draft, scheduled, live, closed
            $table->timestamps();
        });

        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_session_id')->constrained('auction_sessions')->cascadeOnDelete();
            $table->foreignId('artwork_id')->unique()->constrained('artworks')->cascadeOnDelete();
            $table->unsignedSmallInteger('lot_number');
            $table->unsignedBigInteger('starting_price');
            $table->unsignedBigInteger('reserve_price');
            $table->unsignedBigInteger('current_price')->default(0);
            $table->foreignId('highest_bidder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->unsignedSmallInteger('extended_count')->default(0);
            $table->string('status', 20)->default('pending')->index(); // pending, open, sold, unsold
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('final_price')->nullable();
            $table->timestamps();
            $table->unique(['auction_session_id', 'lot_number']);
            $table->index(['status', 'closes_at']);
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auction_session_id')->constrained('auction_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('deposit_amount');
            $table->string('status', 20)->default('pending'); // pending, active, refunded, applied
            $table->unsignedSmallInteger('paddle_number')->nullable();
            $table->timestamps();
            $table->unique(['auction_session_id', 'user_id']);
            $table->unique(['auction_session_id', 'paddle_number']);
        });

        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->boolean('is_auto')->default(false);
            $table->timestamps();
            $table->index(['lot_id', 'amount']);
        });

        Schema::create('auto_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('max_amount');
            $table->timestamps();
            $table->unique(['lot_id', 'user_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lot_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('hammer_price');
            $table->unsignedBigInteger('deposit_credit')->default(0);
            $table->unsignedBigInteger('amount_due');
            $table->unsignedBigInteger('artist_share');
            $table->unsignedBigInteger('gallery_share');
            $table->unsignedBigInteger('platform_share');
            $table->string('status', 20)->default('pending')->index(); // pending, paid, expired
            $table->dateTime('due_at');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // deposit, order
            $table->unsignedBigInteger('payable_id');
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending')->index(); // pending, paid, failed
            $table->dateTime('paid_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
            $table->index(['type', 'payable_id']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code', 16)->unique();
            $table->dateTime('issued_at');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'certificates', 'payments', 'orders', 'auto_bids', 'bids', 'registrations', 'lots', 'auction_sessions', 'artworks'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
