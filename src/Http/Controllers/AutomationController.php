<?php

declare(strict_types=1);

namespace ServerCreator\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ServerCreator\Services\Automations;

final readonly class AutomationController
{
    public function __construct(private Automations $automations) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($this->automations->available(), 404);

        return new JsonResponse(['servers' => $this->automations->servers((string) $request->query('query', ''))]);
    }
}
