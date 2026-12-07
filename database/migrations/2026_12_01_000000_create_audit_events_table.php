<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // `kabinet/audit`'s events (`AuditStore`): one row per change, the last N per record.
        Schema::create('kabinet_audit_events', function (Blueprint $table) {
            $table->id();
            $table->string('resource');
            // Keys as the protocol has them: opaque strings, whatever the record's key column is.
            $table->string('record_key');
            $table->string('type');
            $table->string('action')->nullable();
            // Who it was when they made the change: a rename or a deletion later doesn't rewrite history.
            $table->string('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->timestamp('at');
            $table->json('changes');
            $table->index(['resource', 'record_key', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kabinet_audit_events');
    }
};
