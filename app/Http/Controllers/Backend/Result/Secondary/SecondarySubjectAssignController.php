<?php

/**
 * @OSHIT SUTRA DHAR
 */

namespace App\Http\Controllers\Backend\Result\Secondary;

use App\Helpers\GlobalHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Resource;
use App\Models\MasterSetup\Institution;
use App\Models\Result\SecondarySubjectAssign;
use App\Models\Result\SecondarySubjectAssignDetails;
use App\Models\TeacherSubjectAssign;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecondarySubjectAssignController extends Controller
{

    public function index(Request $request)
    {
        $institution_id = Institution::current() ?? $request->institution_id;

        $query = SecondarySubjectAssign::with('institution', 'medium', 'academic_class')->latest();
        $query->whereLike($request->field_name, $request->value);
        $query->whereAny('institution_id', $institution_id);
        $query->whereAny('medium_id', $request->medium_id);
        $query->whereAny('academic_class_id', $request->academic_class_id);

        $datas = $query->paginate($request->pagination);
        return new Resource($datas);
    }


    public function create()
    {
        return view('layouts.backend_app');
    }


    public function store(Request $request)
    {
        if ($this->validateCheck($request)) {
            try {
                DB::beginTransaction();

                $details = $request->details;
                $data    = $request->except('details');

                // exists check
                $exists = SecondarySubjectAssign::where([
                    'institution_id'    => $data['institution_id'],
                    'medium_id'         => $data['medium_id'],
                    'academic_class_id' => $data['academic_class_id'],
                    'academic_group_id' => $data['academic_group_id'],
                ])->first();
                if (!empty($exists)) {
                    return response()->json(['error' => 'Sorry!! Already subject assign'], 200);
                }

                $subjectAssign = SecondarySubjectAssign::create($data);
                if ($subjectAssign) {
                    $subjectAssign->details()->createMany($details);
                }
                DB::commit();
                return response()->json(['message' => 'Create Successfully!', 'id' => $subjectAssign->id ?? ''], 200);
            } catch (Exception $ex) {
                DB::rollBack();
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }

    public function show(Request $request, SecondarySubjectAssign $secondarySubjectAssign)
    {
        if ($request->format() == 'html') {
            return view('layouts.backend_app');
        }
        $secondarySubjectAssign->load('details');
        return $secondarySubjectAssign;
    }

    public function edit(SecondarySubjectAssign $secondarySubjectAssign)
    {
        return view('layouts.backend_app');
    }

    public function update(Request $request, SecondarySubjectAssign $secondarySubjectAssign)
    {
        if ($this->validateCheck($request, $secondarySubjectAssign->id)) {
            try {
                DB::beginTransaction();
                $data = $request->except('details');

                $secondarySubjectAssign->update($data);

                // exists check
                $count = SecondarySubjectAssign::where([
                    'institution_id'    => $data['institution_id'],
                    'medium_id'         => $data['medium_id'],
                    'academic_class_id' => $data['academic_class_id'],
                ])->count();
                if ($count == 2) {
                    DB::rollBack();
                    return response()->json(['error' => 'Sorry!! Already subject assign'], 200);
                }

                // update, delete, insert
                GlobalHelper::updelsert(
                    'secondary_subject_assign_id',
                    $secondarySubjectAssign->id,
                    SecondarySubjectAssignDetails::class,
                    $request->details
                );

                DB::commit();
                return response()->json(['message' => 'Update Successfully!'], 200);
            } catch (Exception $ex) {
                DB::rollBack();
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }


    public function destroy(SecondarySubjectAssign $secondarySubjectAssign)
    {
        $secondarySubjectAssign->details()->delete();
        if ($secondarySubjectAssign->delete()) {
            return response()->json(['message' => 'Delete Successfully!'], 200);
        } else {
            return response()->json(['error' => 'Delete Unsuccessfully!'], 200);
        }
    }

    public function subjectLists(Request $request)
    {
        $subjects = [];

        // Step 1: Check for secondary subject assignment based on institution/class/medium
        $subjectAssign = SecondarySubjectAssign::where([
            'institution_id'    => $request->institution_id,
            'medium_id'         => $request->medium_id,
            'academic_class_id' => $request->academic_class_id,
            'academic_group_id' => $request->academic_group_id,
        ])->first();

        // return $subjectAssign;

        // Step 2: If assignment exists
        if (!empty($subjectAssign)) {
            // Base subjects from assignment
            $assignedSubjectDetails = $subjectAssign->details()->with('subject')->get();

            // Step 3: Check if the logged-in user is a teacher
            $authAdminId = auth()->id();
            $teacherSubjectIds = TeacherSubjectAssign::where('admin_id', $authAdminId)
                ->pluck('subject_id')
                ->toArray();

            // Step 4: Filter based on teacher subject_ids, if any found
            if (!empty($teacherSubjectIds)) {
                $assignedSubjectDetails = $assignedSubjectDetails->filter(function ($item) use ($teacherSubjectIds) {
                    return in_array($item->subject_id, $teacherSubjectIds);
                })->values(); // reset keys
            }

            // Set subjects
            $subjects = $assignedSubjectDetails;
        }

        return response()->json($subjects);
    }


    public function validateCheck($request, $id = null)
    {
        return $request->validate([
            'details.*.subject_id' => 'required',
        ]);
    }
}
