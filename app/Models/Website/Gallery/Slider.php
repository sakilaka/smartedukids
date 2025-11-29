<?php

/**
 * @Oshit Sutra Dhar
 */

namespace App\Models\Website\Gallery;

use App\Models\MasterSetup\Institution;
use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
    protected $guarded = [];

    public function getSliderAttribute($value)
    {
        return (!empty($value)) ? url('/') . "/storage/$value" : null;
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class)->select(
            'id',
            'name',
        );
    }
}
