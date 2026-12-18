<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Callsheet\Support\Tables;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return Tables::connection();
    }

    public function up(): void
    {
        Schema::create(Tables::name('contacts'), function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('owner_type');
            $table->string('owner_id');
            $table->string('scope_type')->nullable();
            $table->string('scope_id')->nullable();
            $table->string('kind', 16)->default('person');
            $table->string('self_key', 8)->nullable();
            $table->string('full_name')->nullable();
            $table->string('honorific_prefix')->nullable();
            $table->string('given_name')->nullable();
            $table->string('additional_name')->nullable();
            $table->string('family_name')->nullable();
            $table->string('honorific_suffix')->nullable();
            $table->string('nickname')->nullable();
            $table->string('organization')->nullable();
            $table->string('organization_unit')->nullable();
            $table->string('job_title')->nullable();
            $table->string('label')->nullable();
            $table->text('note')->nullable();
            $table->string('external_source', 64)->nullable();
            $table->string('external_id', 191)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id']);
            $table->index(['scope_type', 'scope_id']);
            $table->unique(['owner_type', 'owner_id', 'self_key']);
            $table->unique(['owner_type', 'owner_id', 'external_source', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('contacts'));
    }
};
