<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_issues') && ! Schema::hasColumn('tenant_issues', 'landlord_reply')) {
            Schema::table('tenant_issues', function (Blueprint $table) {
                $table->text('landlord_reply')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_issues') && Schema::hasColumn('tenant_issues', 'landlord_reply')) {
            Schema::table('tenant_issues', function (Blueprint $table) {
                $table->dropColumn('landlord_reply');
            });
        }
    }
};