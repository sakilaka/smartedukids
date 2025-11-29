<?php

/**
 * @OSHIT SUTRA DHAR
 */

namespace App\Models;

use App\Models\Base\BaseModel;
use App\Models\MasterSetup\Institution;

class Calender extends BaseModel
{
    protected $guarded = ['id'];

    protected static $logName = "Calender";

    public function institution(){
        return $this->belongsTo(Institution::class)->select(
            'id',
            'name',
        );
    }
}
