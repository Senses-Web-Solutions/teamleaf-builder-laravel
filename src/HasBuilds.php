<?php

namespace Senses\Builder;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\Relation;

trait HasBuilds
{
    public function canHaveBuilds()
    {
        return true;
    }

    public function rendersBuilds()
    {
        if (property_exists($this, 'rendersBuilds')) {
            return $this->rendersBuilds;
        }
        return true;
    }

    /**
     * Allows a relationship to be registered for a given slot.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphOne
     */
    public function belongsToBuild($slot = 'default') : MorphOne
    {
        $className = Relation::getMorphedModel(Build::class) ?: Build::class;
        return $this->morphOne($className, 'buildable')->where('slot', $slot)->latestOfMany();
    }

    /**
     * Allows a relationship to be registered for a given slot.
     *
     * @return Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function builds() : MorphMany
    {
        $className = Relation::getMorphedModel(Build::class) ?: Build::class;
        return $this->morphMany($className, 'buildable');
    }

    /**
     * Takes the content from the frontend and upserts it into
     * the database.
     *
     * @param array $content
     * @param string $slot
     *
     * @return void
     */
    public function buildContent(array $content, string $slot = 'default') : void
    {
        // Upsert the build for the given slot
        $this->builds()->updateOrCreate([
            'slot' => $slot
        ], [
            'content' => $content
        ]);
    }

    /**
     * Regenerates the processed content for a given slot or all
     *
     * @param string $slot
     *
     * @return void
     */
    public function regenerateContent(string $slot = null) : void
    {
        if($slot) {
            $builds = collect([$this->belongsToBuild($slot)->getResults()]);
        } else {
            $builds = $this->builds;
        }

        foreach ($builds as $build) {
            $build->regenerate();
        }
    }

    /**
     * Retrieves the built content for a slot
     *
     * @param string $slot
     *
     * @return void
     */
    public function renderBuild(string $slot = 'default') : string|null
    {
        $build = $this->belongsToBuild($slot)->getResults();

        if($build) {
            return $build->processed_content;
        }

        return '';
    }
}
