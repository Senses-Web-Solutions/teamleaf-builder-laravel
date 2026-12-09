<?php

namespace Senses\Builder\Commands;

use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class RegenerateBuildsForModel extends Command
{
    protected $signature = 'builder:regenerate_model {model?} {id?}';

    protected $description = 'Regenerate the builds for a model';

    public function handle()
    {
        $model = $this->argument('model');
        $id    = $this->argument('id');
        
        if(!$model) {
            $model = $this->anticipate('Which model do you want to regenerate the builds for?', $this->getModels()->values());
        }
        if(!$id) {
            $id = $this->ask('What is the model\'s ID?');
        }

        $model = $model::findOrFail($id);

        $model->regenerateContent();
    }

    protected function getModels(): Collection
    {
        $models = collect(File::allFiles(app_path()))
            ->map(function ($item) {
                $path = $item->getRelativePathName();
                $class = sprintf('\%s%s',
                    Container::getInstance()->getNamespace(),
                    strtr(substr($path, 0, strrpos($path, '.')), '/', '\\'));

                if(Str::startsWith($class, '\\')) {
                    $class = Str::replaceFirst('\\', '', $class);
                }

                return $class;
            })
            ->filter(function ($class) {
                $valid = false;

                if (class_exists($class)) {
                    $reflection = new \ReflectionClass($class);
                    $valid = $reflection->isSubclassOf(Model::class) &&
                        !$reflection->isAbstract();
                }

                return $valid;
            });

        return $models->values();
    }
}