<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_documents', function (Blueprint $table) {
            $table->string('original_checksum_sha256', 64)->nullable()->index()->after('checksum_sha256');
        });
    }

    public function down(): void
    {
        Schema::table('claim_documents', function (Blueprint $table) {
            $table->dropColumn('original_checksum_sha256');
        });
    }
};
