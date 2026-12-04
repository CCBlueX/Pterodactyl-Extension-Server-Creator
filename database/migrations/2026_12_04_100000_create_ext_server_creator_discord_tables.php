<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_server_creator_discord_accounts', function (Blueprint $table): void {
            $table->unsignedInteger('user_id')->primary();
            $table->string('discord_id', 20)->unique();
            $table->string('username', 64);
            $table->json('roles');
            $table->timestamp('read_at');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('ext_server_creator_role_quotas', function (Blueprint $table): void {
            $table->string('role_id', 20)->primary();
            $table->string('name', 100);
            $table->unsignedInteger('servers')->default(0);
            $table->unsignedInteger('memory')->default(0);
            $table->unsignedInteger('disk')->default(0);
            $table->unsignedInteger('cpu')->default(0);
            $table->unsignedInteger('databases')->default(0);
            $table->unsignedInteger('backups')->default(0);
            $table->unsignedInteger('allocations')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_server_creator_role_quotas');
        Schema::dropIfExists('ext_server_creator_discord_accounts');
    }
};
