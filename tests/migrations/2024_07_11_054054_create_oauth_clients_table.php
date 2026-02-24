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
        Schema::create('oauth_clients', function (Blueprint $table) {
            // Passport 13 uses UUID primary keys by default
            // For backward compatibility with Passport 12, use bigIncrements
            // To use Passport 13 structure, uncomment the uuid line and comment bigIncrements
            $table->bigIncrements('id');
            // $table->uuid('id')->primary();
            
            // Passport 12 structure (backward compatible with Passport 13)
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('name');
            $table->string('secret', 100)->nullable();
            $table->string('provider')->nullable();
            $table->text('redirect');
            $table->boolean('personal_access_client');
            $table->boolean('password_client');
            $table->boolean('revoked');
            $table->timestamps();
            
            // Passport 13 native structure (uncomment to use):
            // $table->uuid('id')->primary();
            // $table->nullableMorphs('owner');
            // $table->string('name');
            // $table->string('secret')->nullable();
            // $table->string('provider')->nullable();
            // $table->text('redirect_uris');
            // $table->text('grant_types');
            // $table->boolean('revoked');
            // $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oauth_clients');
    }
};
