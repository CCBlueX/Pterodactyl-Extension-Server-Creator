<?php

declare(strict_types=1);

namespace ServerCreator\Services;

use Illuminate\Validation\ValidationException;
use Pterodactyl\Models\Server;
use ServerGroups\Models\Group;
use ServerGroups\Synchronizer;
use Throwable;

final readonly class ServerGroups
{
    public function available(): bool
    {
        return class_exists(Synchronizer::class);
    }

    /** @return list<array{id: int, name: string}>|null */
    public function groups(): ?array
    {
        if (! $this->available()) {
            return null;
        }

        try {
            return Group::query()->orderBy('name')->get(['id', 'name'])->map(static fn (Group $group): array => ['id' => $group->id, 'name' => $group->name])->all();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * @return list<int>
     *
     * @throws ValidationException
     */
    public function normalized(mixed $ids): array
    {
        if (! is_array($ids) || array_filter($ids, static fn (mixed $id): bool => ! is_int($id)) !== []) {
            throw ValidationException::withMessages(['groups' => 'Choose server groups from the list.']);
        }

        return Group::query()->whereKey($ids)->orderBy('name')->pluck('id')->all();
    }

    /**
     * @param  list<int>  $ids
     */
    public function join(Server $server, array $ids): void
    {
        if ($ids === [] || ! $this->available()) {
            return;
        }

        try {
            foreach (Group::query()->whereKey($ids)->get() as $group) {
                $group->servers()->syncWithoutDetaching([$server->id]);
            }

            dispatch(static fn () => app(Synchronizer::class)->sync())->onQueue('standard');
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
