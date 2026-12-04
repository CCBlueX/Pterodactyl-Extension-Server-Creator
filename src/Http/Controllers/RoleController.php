<?php

declare(strict_types=1);

namespace ServerCreator\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ServerCreator\Exceptions\CreatorException;
use ServerCreator\Models\RoleQuota;
use ServerCreator\Services\Discord;
use ServerCreator\Support\Quota;

final readonly class RoleController
{
    public function __construct(private Discord $discord) {}

    public function index(): JsonResponse
    {
        if (! $this->discord->canReadRoles()) {
            return new JsonResponse(['configured' => false, 'roles' => [], 'quotas' => $this->quotas(), 'error' => null]);
        }

        try {
            $roles = $this->discord->roles();
        } catch (CreatorException $exception) {
            return new JsonResponse(['configured' => true, 'roles' => [], 'quotas' => $this->quotas(), 'error' => $exception->getMessage()]);
        }

        foreach ($roles as $role) {
            RoleQuota::query()->whereKey($role['id'])->where('name', '!=', $role['name'])->update(['name' => mb_substr($role['name'], 0, 100)]);
        }

        return new JsonResponse(['configured' => true, 'roles' => $roles, 'quotas' => $this->quotas(), 'error' => null]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $limits = array_map(intval(...), $request->validate(
            collect(Quota::RESOURCES)->mapWithKeys(static fn (string $resource): array => [$resource => ['required', 'integer', 'min:0', 'max:100000000']])->all(),
        ));

        $role = array_find($this->discord->roles(), static fn (array $role): bool => $role['id'] === $id)
            ?? throw new CreatorException('This role is not in the Discord server.');

        RoleQuota::query()->updateOrCreate(['role_id' => $id], ['name' => mb_substr($role['name'], 0, 100)] + $limits);

        return $this->index();
    }

    public function destroy(string $id): JsonResponse
    {
        RoleQuota::query()->whereKey($id)->delete();

        return $this->index();
    }

    /** @return list<array{role_id: string, name: string, limits: array<string, int>}> */
    private function quotas(): array
    {
        return RoleQuota::query()->orderBy('name')->get()->map(static fn (RoleQuota $quota): array => ['role_id' => $quota->role_id, 'name' => $quota->name, 'limits' => $quota->limits()])->values()->all();
    }
}
