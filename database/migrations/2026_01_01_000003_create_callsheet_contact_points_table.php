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
        Schema::create(Tables::name('contact_points'), function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('contact_id')->constrained(Tables::name('contacts'))->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('value', 320)->nullable();
            $table->string('raw_value', 320)->nullable();
            $table->string('comparison_key', 320);
            $table->boolean('is_valid')->default(true);
            $table->char('country_code', 2)->nullable();
            $table->string('number_type', 24)->nullable();
            $table->string('extension', 16)->nullable();
            $table->string('service', 32)->nullable();
            $table->json('purposes');
            $table->string('label')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_source', 32)->nullable();
            $table->timestamps();

            $table->unique(['contact_id', 'kind', 'comparison_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('contact_points'));
    }
};
