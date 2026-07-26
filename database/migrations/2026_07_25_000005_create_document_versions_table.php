<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            // Denormalized on purpose: lets a download be scoped by tenant
            // without joining, and keeps the global scope working on the model.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            // Where the bytes are. `disk` is stored so moving to S3 later does
            // not orphan the files already written to the local disk.
            $table->string('disk');
            $table->string('path');
            // What the user called it — used only on download, never as a path.
            $table->string('original_name');
            // MIME detected from the CONTENT (finfo), not from the extension.
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            // sha256, 64 hex chars: proves the file was not altered in place.
            $table->string('checksum', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['document_id', 'version']);
            $table->index('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
