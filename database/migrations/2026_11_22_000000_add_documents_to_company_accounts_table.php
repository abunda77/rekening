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
        Schema::table('company_accounts', function (Blueprint $table) {
            // JSON list of stored document paths (PDF or image), e.g. ["company-accounts/documents/ab12cd34_npwp.pdf"].
            $table->json('documents')->nullable()->after('cover_buku');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_accounts', function (Blueprint $table) {
            $table->dropColumn('documents');
        });
    }
};
