<?php

namespace AdamMarshall\FilamentCms\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One of the website's own models, with an image picker of its own.
 */
class Event extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['photo' => 'array'];
}
