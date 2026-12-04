<?php

declare(strict_types=1);

namespace ServerCreator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property string $discord_id
 * @property string $username
 * @property list<string> $roles
 * @property Carbon $read_at
 */
final class DiscordAccount extends Model
{
    public $incrementing = false;

    protected $table = 'ext_server_creator_discord_accounts';

    protected $primaryKey = 'user_id';

    protected $fillable = ['user_id', 'discord_id', 'username', 'roles', 'read_at'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'read_at' => 'datetime'];
    }
}
