<?php

/**
 * @Kamrul Sakil
 */

namespace App\Models;

use App\Models\Base\BaseModel;
use App\Models\MasterSetup\AcademicClass;
use App\Models\MasterSetup\AcademicSession;
use App\Models\MasterSetup\AccountHead;
use App\Models\MasterSetup\Campus;
use App\Models\MasterSetup\Exam;
use App\Models\MasterSetup\Group;
use App\Models\MasterSetup\Institution;
use App\Models\MasterSetup\InstitutionCategory;
use App\Models\MasterSetup\Medium;
use App\Models\MasterSetup\Section;
use App\Models\MasterSetup\Shift;

class AdmitCard extends BaseModel
{
    protected $guarded = ['id'];

    protected static $logName = "AdmitCard";

    protected $fillable = [
        'institution_id',
        'exam_id',
        'institution_category_id',
        'academic_session_id',
        'campus_id',
        'shift_id',
        'medium_id',
        'academic_class_id',
        'group_id',
        'section_id',
        'name',
        'issue_date',
        'expired_date',
        'depend_head_ids', // Store as JSON
        'status',
    ];

    protected $casts = [
        'depend_head_ids' => 'string', // Automatically cast to/from JSON
        'status' => 'boolean',
    ];


    protected $appends = ['depend_head_names'];


    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function institutionCategory()
    {
        return $this->belongsTo(InstitutionCategory::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function campus()
    {
        return $this->belongsTo(Campus::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function medium()
    {
        return $this->belongsTo(Medium::class);
    }

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }
    public function exam()
    {
        return $this->belongsTo(Exam::class)->select('id', 'name');
    }

    /**
     * Accessor for depend_head_ids to ensure it's always an array
     */
    public function getDependHeadIdsAttribute($value)
    {
        if ($value === null || $value === '' || $value === '[]') {
            return ['s'];
        }

        if (is_string($value) && preg_match('/^\\".*\\"$/', $value)) {
            $value = trim($value, '"');
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setDependHeadIdsAttribute($value)
    {
        $this->attributes['depend_head_ids'] = json_encode($value ?? []);
    }

    public function getDependHeadNamesAttribute()
    {
        $ids = $this->depend_head_ids;

        if (!is_array($ids) || count($ids) == 0) {
            return [];
        }

        return AccountHead::whereIn('id', $ids)
            ->pluck('name_en')
            ->toArray();
    }
}
