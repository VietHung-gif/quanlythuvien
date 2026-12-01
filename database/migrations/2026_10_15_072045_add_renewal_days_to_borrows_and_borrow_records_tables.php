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
        Schema::table('borrows', function (Blueprint $table) {
            if (! Schema::hasColumn('borrows', 'renewal_days')) {
                $table->unsignedSmallInteger('renewal_days')->nullable()->default(7)->after('renewal_requested_at');
            }
        });

        Schema::table('borrow_records', function (Blueprint $table) {
            if (! Schema::hasColumn('borrow_records', 'renewal_days')) {
                $table->unsignedSmallInteger('renewal_days')->nullable()->default(7)->after('renewal_requested_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrows', function (Blueprint $table) {
            if (Schema::hasColumn('borrows', 'renewal_days')) {
                $table->dropColumn('renewal_days');
            }
        });

        Schema::table('borrow_records', function (Blueprint $table) {
            if (Schema::hasColumn('borrow_records', 'renewal_days')) {
                $table->dropColumn('renewal_days');
            }
        });
    }
};
