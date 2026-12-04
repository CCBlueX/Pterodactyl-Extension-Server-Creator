<?php

declare(strict_types=1);

namespace ServerCreator\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use ServerCreator\Settings;
use ServerCreator\Support\Embed;

final class NotifyDiscord implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /** @param array{event: string, server: string, link: ?string, owner: string, game: ?string, previous_game?: ?string, resources: array{memory: int, disk: int, cpu: int}, previous?: array{memory: int, disk: int, cpu: int}, at: string} $event */
    public function __construct(public array $event)
    {
        $this->onQueue('standard');
    }

    public function handle(Settings $settings): void
    {
        $url = $settings->discordWebhook();

        if ($url === null) {
            return;
        }

        try {
            $response = Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->acceptJson()->post($url, Embed::for($this->event));
        } catch (ConnectionException) {
            $this->retry('Discord could not be reached');

            return;
        }

        if ($response->status() === 429 || $response->serverError()) {
            $this->retry("Discord answered with HTTP {$response->status()}");
        } elseif ($response->failed()) {
            Log::warning("Server Creator could not post to the Discord webhook: HTTP {$response->status()}.");
        }
    }

    private function retry(string $problem): void
    {
        if ($this->attempts() < $this->tries) {
            $this->release(30 * $this->attempts());

            return;
        }

        Log::warning("Server Creator could not post to the Discord webhook: {$problem}.");
    }
}
