<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Models\User;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Models\DiscordAccount;
use ServerCreator\Models\QuotaLimit;
use ServerCreator\Models\RoleQuota;

final readonly class Roles
{
    public function __construct(private Discord $discord) {}

    /** @return list<array<string, int>> */
    public function limits(User $user): array
    {
        if (! $this->discord->canReadRoles() || ! RoleQuota::query()->exists()) {
            return [];
        }

        $account = DiscordAccount::query()->find($user->id);

        if ($account === null) {
            return [];
        }

        return RoleQuota::query()->whereIn('role_id', $this->held($account))->get()->map(static fn (RoleQuota $quota): array => $quota->limits())->values()->all();
    }

    /** @return array{enabled: bool, linked: array{username: string}|null} */
    public function status(User $user): array
    {
        if (! $this->discord->canLink() || ! RoleQuota::query()->exists()) {
            return ['enabled' => false, 'linked' => null];
        }

        $username = DiscordAccount::query()->whereKey($user->id)->value('username');

        if ($username === null && QuotaLimit::query()->where('user_id', $user->id)->exists()) {
            return ['enabled' => false, 'linked' => null];
        }

        return ['enabled' => true, 'linked' => $username === null ? null : ['username' => $username]];
    }

    /** @return list<string> */
    private function held(DiscordAccount $account): array
    {
        if ($account->read_at->lt(now()->subMinutes(5)) && Cache::add("ext:server-creator:discord-roles:{$account->user_id}", true, 60)) {
            try {
                $account->update(['roles' => $this->discord->memberRoles($account->discord_id) ?? [], 'read_at' => now()]);
            } catch (CreatorException $exception) {
                Log::warning("Server Creator could not read the Discord roles of user {$account->user_id}: {$exception->getMessage()}");
            }
        }

        return $account->roles;
    }
}
