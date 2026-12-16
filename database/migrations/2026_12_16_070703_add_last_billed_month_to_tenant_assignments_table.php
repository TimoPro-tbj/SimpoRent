<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenant_assignments', 'last_billed_month')) {
            Schema::table('tenant_assignments', function (Blueprint $table) {$table->string('last_billed_month', 7)->nullable()->after('balance');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_assignments', 'last_billed_month')) {
            Schema::table('tenant_assignments', function (Blueprint $table) {$table->dropColumn('last_billed_month');
            });
        }
    }
};