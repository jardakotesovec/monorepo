<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\AnnouncementController;
use Pkp\Core\Http\Controllers\Api\AnnouncementTypeController;
use Pkp\Core\Http\Controllers\Api\CustomBlockController;
use Pkp\Core\Http\Controllers\Api\HighlightController;
use Pkp\Core\Http\Controllers\Api\NavigationMenuController;
use Pkp\Core\Http\Controllers\Api\NavigationMenuItemController;
use Pkp\Core\Http\Controllers\Api\PluginController;
use Pkp\Core\Http\Controllers\Api\SidebarBlockController;
use Pkp\Core\Http\Controllers\Api\ThemeController;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Website\Blocks\CustomBlock;

/* What a context and the site have alike. $owner is the parameter of the address that names it: 'context' or 'site'. */

return function (string $owner): void {
    Route::controller(AnnouncementController::class)->prefix('announcements')->name('announcements.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [Announcement::class, $owner])->name('index');
        Route::post('/', 'store')->can('create', [Announcement::class, $owner])->name('store');
        Route::get('{announcement}', 'show')->can('view', 'announcement')->name('show');
        Route::patch('{announcement}', 'update')->can('update', 'announcement')->name('update');
        Route::delete('{announcement}', 'destroy')->can('delete', 'announcement')->name('destroy');
    });

    Route::controller(AnnouncementTypeController::class)->prefix('announcementTypes')->name('announcementTypes.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [AnnouncementType::class, $owner])->name('index');
        Route::post('/', 'store')->can('create', [AnnouncementType::class, $owner])->name('store');
        Route::patch('{announcementType}', 'update')->can('update', 'announcementType')->name('update');
        Route::delete('{announcementType}', 'destroy')->can('delete', 'announcementType')->name('destroy');
    });

    Route::controller(HighlightController::class)->prefix('highlights')->name('highlights.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [Highlight::class, $owner])->name('index');
        Route::post('/', 'store')->can('create', [Highlight::class, $owner])->name('store');
        Route::put('order', 'order')->can('create', [Highlight::class, $owner])->name('order');
        Route::get('{highlight}', 'show')->can('view', 'highlight')->name('show');
        Route::patch('{highlight}', 'update')->can('update', 'highlight')->name('update');
        Route::delete('{highlight}', 'destroy')->can('delete', 'highlight')->name('destroy');
    });

    Route::controller(NavigationMenuController::class)->prefix('navigationMenus')->name('navigationMenus.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [NavigationMenu::class, $owner])->name('index');
        Route::post('/', 'store')->can('create', [NavigationMenu::class, $owner])->name('store');
        Route::get('{navigationMenu}', 'show')->can('view', 'navigationMenu')->name('show');
        Route::patch('{navigationMenu}', 'update')->can('update', 'navigationMenu')->name('update');
        Route::delete('{navigationMenu}', 'destroy')->can('delete', 'navigationMenu')->name('destroy');
    });

    Route::controller(NavigationMenuItemController::class)->prefix('navigationMenuItems')->name('navigationMenuItems.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [NavigationMenuItem::class, $owner])->name('index');
        Route::get('types', 'types')->can('viewAny', [NavigationMenuItem::class, $owner])->name('types');
        Route::post('/', 'store')->can('create', [NavigationMenuItem::class, $owner])->name('store');
        Route::get('{navigationMenuItem}', 'show')->can('view', 'navigationMenuItem')->name('show');
        Route::patch('{navigationMenuItem}', 'update')->can('update', 'navigationMenuItem')->name('update');
        Route::delete('{navigationMenuItem}', 'destroy')->can('delete', 'navigationMenuItem')->name('destroy');
    });

    Route::controller(ThemeController::class)->group(function () use ($owner) {
        Route::get('themes', 'index')->can('viewAny', [Manifest::class, $owner])->name('themes.index');
        Route::put('theme', 'update')->can('chooseTheme', [Manifest::class, $owner])->name('theme.update');
    });

    Route::get('sidebarBlocks', SidebarBlockController::class)->can('viewAny', [Manifest::class, $owner])->name('sidebarBlocks');

    Route::controller(CustomBlockController::class)->prefix('customBlocks')->name('customBlocks.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [CustomBlock::class, $owner])->name('index');
        Route::post('/', 'store')->can('create', [CustomBlock::class, $owner])->name('store');
        Route::patch('{customBlock}', 'update')->can('create', [CustomBlock::class, $owner])->name('update');
        Route::delete('{customBlock}', 'destroy')->can('create', [CustomBlock::class, $owner])->name('destroy');
    });

    Route::controller(PluginController::class)->prefix('plugins')->name('plugins.')->group(function () use ($owner) {
        Route::get('/', 'index')->can('viewAny', [Manifest::class, $owner])->name('index');
        Route::patch('{plugin}', 'update')->can('update', ['plugin', $owner])->name('update');
        Route::get('{plugin}/settings', 'settings')->can('manageSettings', ['plugin', $owner])->name('settings.show');
        Route::patch('{plugin}/settings', 'updateSettings')->can('manageSettings', ['plugin', $owner])->name('settings.update');
    });
};
