<?php

/**
 * @OSHIT SUTRA DHAR
 */

namespace App\Models;

use App\Models\Base\BaseModel;
use App\Models\MasterSetup\AcademicClass;
use App\Models\MasterSetup\Institution;

class ClassRoutine extends BaseModel
{
    protected $guarded = ['id'];

    protected static $logName = "ClassRoutine";

    public function institution()
    {
        return $this->belongsTo(Institution::class)->select(
            'id',
            'name',
        );
    }

    public function academic_class()
    {
        return $this->belongsTo(AcademicClass::class)->select('id', 'name', 'institution_category_id');
    }
}
