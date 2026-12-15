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
        if (! Schema::hasColumn('work_orders', 'completed_quantity')) {
            Schema::table('work_orders', function (Blueprint $table) {
                $table->unsignedInteger('completed_quantity')->default(0)->after('quantity');
            });
        }

        if (\Illuminate\Support\Facades\DB::getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE work_orders MODIFY COLUMN status ENUM('pending', 'allocated', 'in_process', 'partially_completed', 'for_approval', 'returned', 'completed') NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('work_orders', function (Blueprint $table) {
                $table->string('status')->default('pending')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE work_orders MODIFY COLUMN status ENUM('pending', 'allocated', 'in_process', 'for_approval', 'returned', 'completed') NOT NULL DEFAULT 'pending'");
        }

        if (Schema::hasColumn('work_orders', 'completed_quantity')) {
            Schema::table('work_orders', function (Blueprint $table) {
                $table->dropColumn('completed_quantity');
            });
        }
    }
};
