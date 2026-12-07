<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SceneController;
use App\Http\Controllers\SystemCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('projects.index'));

Route::get('/system-check', SystemCheckController::class)->name('system.check');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/new', [ProjectController::class, 'create'])->name('projects.create');
Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
Route::post('/projects/{project}/generate', [ProjectController::class, 'generate'])->name('projects.generate');
Route::post('/projects/{project}/approve', [ProjectController::class, 'approve'])->name('projects.approve');
Route::post('/projects/{project}/render', [ProjectController::class, 'render'])->name('projects.render');
Route::post('/projects/{project}/audio', [ProjectController::class, 'audio'])->name('projects.audio');
Route::get('/projects/{project}/renders/{report}', [ProjectController::class, 'video'])->name('projects.video');
Route::get('/projects/{project}/logs/{log}', [ProjectController::class, 'log'])->name('projects.log');

Route::patch('/projects/{project}/scenes/{scene}', [SceneController::class, 'update'])->name('scenes.update');
Route::post('/projects/{project}/scenes/{scene}/fix', [SceneController::class, 'fix'])->name('scenes.fix');
Route::post('/projects/{project}/scenes/{scene}/regenerate', [SceneController::class, 'regenerate'])->name('scenes.regenerate');
Route::post('/projects/{project}/chunks/{chunk}/regenerate', [SceneController::class, 'regenerateChunk'])->name('chunks.regenerate');
