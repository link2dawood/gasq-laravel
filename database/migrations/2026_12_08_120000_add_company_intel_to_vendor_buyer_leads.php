<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hold the Growjo company snapshot on the lead.
 *
 * The figures are persisted rather than fetched at render time for two reasons:
 * every Growjo call is billed, and a lead list must not wait on a third party to
 * paint. company_intel_domain records which domain the figures were pulled for,
 * so a later correction to the domain is visibly a different lookup.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_buyer_leads', function (Blueprint $table) {
            if (! Schema::hasColumn('vendor_buyer_leads', 'company_intel_domain')) {
                $table->string('company_intel_domain', 253)->nullable()->after('company');
            }
            if (! Schema::hasColumn('vendor_buyer_leads', 'company_intel')) {
                $table->json('company_intel')->nullable()->after('company_intel_domain');
            }
            if (! Schema::hasColumn('vendor_buyer_leads', 'company_intel_at')) {
                $table->timestamp('company_intel_at')->nullable()->after('company_intel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_buyer_leads', function (Blueprint $table) {
            $table->dropColumn(['company_intel_domain', 'company_intel', 'company_intel_at']);
        });
    }
};
