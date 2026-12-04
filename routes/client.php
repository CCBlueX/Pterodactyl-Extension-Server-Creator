<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ServerCreator\Http\Controllers\ClientController;
use ServerCreator\Http\Controllers\DiscordController;
use ServerCreator\Http\Controllers\MinecraftController;

Route::get('/', [ClientController::class, 'index']);
Route::post('/servers', [ClientController::class, 'store'])->middleware('throttle:5,1');
Route::delete('/discord', [DiscordController::class, 'unlink']);
Route::get('/games/{id}/software', [MinecraftController::class, 'software'])->whereNumber('id');
Route::get('/games/{id}/software/{type}', [MinecraftController::class, 'versions'])->whereNumber('id')->where('type', '[A-Z_]{2,32}');
Route::get('/games/{id}/modpacks', [MinecraftController::class, 'modpacks'])->whereNumber('id');
Route::get('/games/{id}/modpacks/{source}/{project}', [MinecraftController::class, 'modpackVersions'])->whereNumber('id')->whereIn('source', ['modrinth', 'ftb', 'curseforge']);
