<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ServerCreator\Http\Controllers\DiscordController;

Route::get('/discord/link', [DiscordController::class, 'link']);
Route::get('/discord/callback', [DiscordController::class, 'callback']);
