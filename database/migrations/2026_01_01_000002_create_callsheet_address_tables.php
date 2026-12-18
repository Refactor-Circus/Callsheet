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
        Schema::create(Tables::name('addresses'), function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('contact_id')->constrained(Tables::name('contacts'))->cascadeOnDelete();
            $table->char('country_code', 2);
            $table->string('administrative_area', 64)->nullable();
            $table->string('locality')->nullable();
            $table->string('dependent_locality')->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->string('sorting_code', 32)->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('address_line3')->nullable();
            $table->string('organization')->nullable();
            $table->string('recipient')->nullable();
            $table->boolean('is_residential')->nullable();
            $table->string('locale', 16)->nullable();
            $table->json('purposes');
            $table->string('label')->nullable();
            $table->char('fingerprint', 64);
            $table->json('validation_issues')->nullable();
            $table->string('verification_status', 16)->nullable();
            $table->string('verification_provider', 64)->nullable();
            $table->string('verification_reference', 191)->nullable();
            $table->json('verification_suggestion')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('verification_retain_until')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('geocode_granularity', 16)->nullable();
            $table->timestamps();

            $table->unique(['contact_id', 'fingerprint']);
        });

        Schema::create(Tables::name('defaults'), function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('holder_type');
            $table->string('holder_id');
            $table->string('purpose', 32);
            $table->foreignUlid('address_id')->constrained(Tables::name('addresses'))->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['holder_type', 'holder_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('defaults'));
        Schema::dropIfExists(Tables::name('addresses'));
    }
};
