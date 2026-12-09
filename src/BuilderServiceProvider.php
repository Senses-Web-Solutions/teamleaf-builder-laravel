<?php

namespace Senses\Builder;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Senses\Builder\Commands\RegenerateBuildsForModel;

class BuilderServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        // $this->mergeConfigFrom(__DIR__ . '/../config/builder.php', 'builder');

        $this->app->bind('command.builder:regenerate_model', RegenerateBuildsForModel::class);

        $this->commands([
            'command.builder:regenerate_model'
        ]);

//        Route::macro('builder', function () {
//            Route::resource('block-groups', BlockGroupController::class);
//        });

        $this->configurePublishing();
    }

    protected function configurePublishing()
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

//          $this->publishes([
//              __DIR__.'/../config/builder.php', config_path('builder.php')
//          ], 'builder-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/create_builds_table.php.stub' => database_path('migrations/' . date('Y_m_d_His', time()) . '_create_builds_table.php'),
            __DIR__ . '/../database/migrations/create_block_groups_table.php.stub' => database_path('migrations/' . date('Y_m_d_His', time()) . '_create_block_groups_table.php'),
        ], 'migrations');
    }

}
