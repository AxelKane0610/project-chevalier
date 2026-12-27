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
        Schema::create('hps_purchase_order', function (Blueprint $table) {
            $table->id();
            $table->enum('t1', ['1', '2']);
            $table->integer('po_number');
            $table->integer('total_money');
            $table->integer('remained_money');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['1', '2']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hps_purchase_order');
    }
};
