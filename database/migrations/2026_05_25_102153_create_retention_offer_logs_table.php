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
        Schema::create('retention_offer_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loyalty_member_id');
            $table->timestamps();
            $table->foreign('loyalty_member_id')
                ->references('id')
                ->on('loyalty_members')
                ->onUpdate('cascade')
                ->onDelete('cascade');;
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('retention_offer_logs', function (Blueprint $table) {
            $table->dropForeign(['loyalty_member_id']);
        });
        Schema::dropIfExists('retention_offer_logs');
    }
};
