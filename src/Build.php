<?php

namespace Senses\Builder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class Build extends Model 
{
    protected $fillable = [
        'content', 'processed_content', 'slot', 'related_models'
    ];

    protected static function booted()
    {
        static::saved(function ($build) {
            $build->regenerate(); // Whenever the build is saved, regenerate the content.
        });
    }

    /**
     * Accessor for the content attribute
     *
     * @param string $content
     * @return array
     */
    public function getContentAttribute($content)
    {
        /*
            Recurse through the content and fill in
            any related models we find.
        */
        $content = json_decode($content, true);
        $relatedModels = $this->related_models;

        $a = []; // useless array.

        // use the $modify closure to fill in the actual model.
        $this->recurseRelatedModels($content, $a, function ($relatedModel) use ($relatedModels) {
            // get the first where the class and id match 
            $relatedModel['data'] = $relatedModels->first(function ($value) use ($relatedModel) {
                return get_class($value) === $relatedModel['model'] && $value->id === (int) $relatedModel['id'];
            });
            return $relatedModel;
        });

        return $content;
    }

    /** 
     * Setter for the content attribute
     *
     * @param array $content
     * @return void
     */
    public function setContentAttribute($content)
    {
        /*
            When the content attribute is modified, crawl it and extract any
            related models that are stored in the data and use this to update the
            'related_models' array.
        */
        $relatedModels = [];

        // use the modify closure to unset the data before it goes into the database.
        $this->recurseRelatedModels($content, $relatedModels, function ($relatedModel) { 
            unset($relatedModel['data']);
            return $relatedModel;
        });

        // bypass the setter, this is already formatted how we need it.
        $this->attributes['related_models'] = json_encode($relatedModels);
        $this->attributes['content'] = json_encode($content);
    }

    /**
     * Accessor for related models, resolves them to their model definition
     *
     * @param string $relatedModels
     * @return Illuminate\Support\Collection
     */
    public function getRelatedModelsAttribute($relatedModels)
    {
        /*
            When the array is accessed, resolve the models.
            Queries are grouped by model to improve performance for
            larger builds.
        */
        $relatedModels = json_decode($relatedModels, true) ?? [];

        // build up a model map of model => ids
        $modelMap = collect($relatedModels)->mapToGroups(function ($item, $key) {
            return [$item['model'] => $item['id']];
        })->toArray();

        $resolvedModels = collect();

        // loop and resolve the models
        foreach($modelMap as $model => $ids) {
            $resolvedModels = $resolvedModels->concat($this->resolveMultipleModels($model, $ids));
        }

        // return the collection
        return $resolvedModels;
    }

    /**
     * Related models setter, formats them into a database friendly format.
     *
     * @param array $models
     * @return void
     */
    public function setRelatedModelsAttribute($models)
    {
        /*
            It's very unlikely for this mutator to actually be triggered. We bypass it
            when setting the content. This is there more for symmetry than anything else
        */
        $relatedModels = [];
        foreach($models as $model)
        {
            $relatedModels[] = [
                'model' => get_class($model),
                'id'    => $model->id
            ];
        }
        $this->attributes['related_models'] = json_encode($relatedModels);
    }

    /**
     * Resolves a model from its database format.
     *
     * @param string $model
     * @param string|int $id
     * @return Model|null
     */
    protected function resolveModel(string $model, $id) : ?Model
    {
        /*
            Helper function to resolve a model from a string name and id.
        */
        if(class_exists($model)) {
            // if it's a full class string already, get it that way
            return $model::findOrFail($id);
        } else if ($class = Relation::getMorphedModel($model)) {
            // otherwise, it could be a morph mapped string
            return $class::findOrFail($id);
        }

        // we should never get here.
        return null;
    }

    /**
     * Resolves multiple models from its database format, grouped by model.
     *
     * @param string $model
     * @param iterable $ids
     * @return Illuminte\Support\Collection
     */
    protected function resolveMultipleModels(string $model, iterable $ids) : Collection
    {
        /*
            Helper function to resolve multiple models from a string name and id array.
        */
        if(class_exists($model)) {
            // if it's a full class string already, get it that way
            return $model::whereIn('id', $ids)->get();
        } else if ($class = Relation::getMorphedModel($model)) {
            // otherwise, it could be a morph mapped string
            return $class::whereIn('id', $ids)->get();
        }

        // we should never get here.
        return collect();
    }
   
    /**
     * Recurse through content and extract related models.
     * 
     * Optional $modify parameter for a closure to modify related model arrays when found.
     *
     * @param array $content
     * @param array $models
     * @param \Closure $modify
     * @return void
     */
    protected function recurseRelatedModels(array &$content, array &$models, \Closure $modify = null)
    {
         /*
            Crawls the builder content JSON array and fishes out any related models.
        */
        foreach($content as $key => &$value)
        {
            if(is_array($value)) {
                if($this->isRelatedModelBlock($value)) {
                    if(isset($value['model']) && isset($value['id'])) {
                        // make sure the model exists
                        if(class_exists($value['model'])) {
                            $models[] = [
                                'model' => $value['model'],
                                'id'    => $value['id']
                            ];
                        } else if ($class = Relation::getMorphedModel($value['model'])) {
                            $models[] = [
                                'model' => $class,
                                'id'    => $value['id']
                            ];
                        }

                        if(!is_null($modify)) {
                            $content[$key] = $modify($value);
                        }
                    }
                } else {
                    $this->recurseRelatedModels($value, $models, $modify);
                }
            }
        }
    }

    /**
     * Checks if an array is a "related model" block
     *
     * @param array $item
     * @return boolean
     */
    protected function isRelatedModelBlock(array $item) 
    {
        /*
            Checks to see if the given array contains a related model.
        */
        return isset($item['_related_model']) && $item['_related_model'] === true;
    }

    /**
     * Regenerate the processed content for the build.
     *
     * @return void
     */
    public function regenerate($save = true) : void
    {
        // Retrieve the class.
        if(class_exists($this->buildable_type)) {
            $class = $this->buildable_type;
        } else {
            $class = Relation::getMorphedModel($this->buildable_type);
            if (!$class) {
                throw new \Exception("Could not find model for buildable type: {$this->buildable_type}");
            }
        }
        // Check if we should generate processed content for this model.
        if ((new $class)->rendersBuilds()) {
            $builder = new Builder($this);
            $this->processed_content = $builder->build($this->content);
            if($save) {
                $this->saveQuietly();
            }
        }
    }

}