<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ext_server_creator_games', function (Blueprint $table): void {
            $table->json('minecraft')->nullable();
        });

        Schema::create('ext_server_creator_setups', function (Blueprint $table): void {
            $table->unsignedInteger('server_id')->primary();
            $table->unsignedInteger('user_id');
            $table->json('payload');
            $table->string('step', 16);
            $table->string('plan', 64)->nullable();
            $table->unsignedTinyInteger('percent')->default(0);
            $table->string('message', 1000)->default('');
            $table->string('error', 1000)->nullable();
            $table->timestamps();

            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_server_creator_setups');

        Schema::table('ext_server_creator_games', function (Blueprint $table): void {
            $table->dropColumn('minecraft');
        });
    }
};
