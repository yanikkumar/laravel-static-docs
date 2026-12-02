<?php

use Illuminate\Support\Facades\Route;
use YanikKumar\StaticDocs\Http\Controllers\DocsAdminController;
use YanikKumar\StaticDocs\Http\Controllers\DocsViewerController;

Route::middleware(config('static-docs.viewer_middleware', ['web']))
    ->prefix(config('static-docs.route_prefix', 'docs'))
    ->group(function (): void {
        Route::get('/', [DocsViewerController::class, 'index'])->name('static-docs.index');
        Route::get('/{slug}', [DocsViewerController::class, 'show'])->name('static-docs.show');
    });

Route::middleware(config('static-docs.admin_middleware', ['web', 'auth']))
    ->prefix(config('static-docs.admin_route_prefix', 'docs-manager'))
    ->group(function (): void {
        Route::get('/', [DocsAdminController::class, 'index'])->name('static-docs.admin.index');
        Route::get('/create', [DocsAdminController::class, 'create'])->name('static-docs.admin.create');
        Route::post('/', [DocsAdminController::class, 'store'])->name('static-docs.admin.store');
        Route::get('/{slug}/edit', [DocsAdminController::class, 'edit'])->name('static-docs.admin.edit');
        Route::put('/{slug}', [DocsAdminController::class, 'update'])->name('static-docs.admin.update');
        Route::delete('/bulk-destroy', [DocsAdminController::class, 'bulkDestroy'])->name('static-docs.admin.bulkDestroy');
        Route::delete('/{slug}', [DocsAdminController::class, 'destroy'])->name('static-docs.admin.destroy');
        Route::post('/theme', [DocsAdminController::class, 'updateTheme'])->name('static-docs.admin.theme');
        Route::post('/rebuild', [DocsAdminController::class, 'rebuild'])->name('static-docs.admin.rebuild');
    });
