<?php

declare(strict_types=1);

namespace ServerCreator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

/**
 * @property int $server_id
 * @property int $user_id
 * @property array{software: array{type: string, version: string}|null, modpack: array{source: string, project: string, version: string}|null, world: array{difficulty: string, gamemode: string, max_players: int, motd: string, whitelist: bool, hardcore: bool, seed: string, level_type: string}, player: string|null, note?: string} $payload
 * @property string $step
 * @property string|null $plan
 * @property int $percent
 * @property string $message
 * @property string|null $error
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property Server $server
 * @property User $user
 */
final class Setup extends Model
{
    public $incrementing = false;

    protected $table = 'ext_server_creator_setups';

    protected $primaryKey = 'server_id';

    protected $fillable = ['server_id', 'user_id', 'payload', 'step', 'plan', 'percent', 'message', 'error'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'percent' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
