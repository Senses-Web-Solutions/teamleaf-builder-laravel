<?php

namespace Senses\Builder;

use Illuminate\Database\Eloquent\Model;

class BlockGroup extends Model
{

    use HasBuilds;

    protected $fillable = [
        'display_name', 'name', 'categories', 'description'
    ];

    protected $casts = [
      'categories' => 'array'
    ];

    protected $appends = [
      'type', 'content'
    ];

    public function getTypeAttribute(): string
    {
        return 'block-group';
    }

    public function getContentAttribute()
    {
        return optional($this->belongsToBuild()->getResults())->content;
    }

}
