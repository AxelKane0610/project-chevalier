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
        Schema::table('hps_purchase_order', function (Blueprint $table) {
            //
            $table->bigInteger('po_number')->change();
            $table->bigInteger('total_money')->change();
            $table->bigInteger('remained_money')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hps_purchase_order', function (Blueprint $table) {
            //
            $table->integer('po_number')->change();
            $table->integer('total_money')->change();
            $table->integer('remained_money')->change();
        });
    }
};
