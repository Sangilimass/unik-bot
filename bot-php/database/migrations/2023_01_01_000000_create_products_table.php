<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('asin')->index();
            $table->string('title');
            $table->string('image_url');
            $table->string('price_original');
            $table->string('price_discount');
            $table->string('currency');
            $table->string('affiliate_link');
            $table->string('fingerprint')->unique()->index();
            $table->string('apify_item_id')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->string('telegram_message_id')->nullable();
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('products');
    }
};