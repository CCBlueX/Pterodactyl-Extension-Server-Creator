<?php

declare(strict_types=1);

namespace ServerCreator\Models;

use Illuminate\Database\Eloquent\Model;
use ServerCreator\Support\Quota;

/**
 * @property string $role_id
 * @property string $name
 * @property int $servers
 * @property int $memory
 * @property int $disk
 * @property int $cpu
 * @property int $databases
 * @property int $backups
 * @property int $allocations
 */
final class RoleQuota extends Model
{
    public $incrementing = false;

    protected $table = 'ext_server_creator_role_quotas';

    protected $primaryKey = 'role_id';

    protected $keyType = 'string';

    protected $fillable = ['role_id', 'name', 'servers', 'memory', 'disk', 'cpu', 'databases', 'backups', 'allocations'];

    /** @return array<string, int> */
    public function limits(): array
    {
        return array_map(intval(...), $this->only(Quota::RESOURCES));
    }
}
