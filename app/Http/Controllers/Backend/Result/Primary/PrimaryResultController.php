<?php

/**
 * @OSHIT SUTRA DHAR
 */

namespace App\Http\Controllers\Backend\Result\Primary;

use App\Http\Controllers\Backend\Result\Primary\Traits\ResultTrait;
use App\Http\Resources\Resource;
use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\MasterSetup\Exam;
use App\Models\Student;
use App\Models\MasterSetup\Institution;
use App\Models\Result\PrimaryClassTestResult;
use App\Models\Result\PrimaryClassTestResultMarks;
use App\Models\Result\PrimaryResult;
use App\Models\Result\PrimaryResultDetails;
use App\Models\Result\PrimarySubjectAssign;
use App\Models\TeacherSubjectAssign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PrimaryResultController extends Controller
{
    use ResultTrait;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $institution_id = Institution::current() ?? $request->institution_id;

        $query = PrimaryResult::latest('id')->with(
            'academic_session',
            'institution',
            'campus',
            'shift',
            'medium',
            'academic_class',
            'group',
            'section',
            'exam',
        );

        // Apply normal filters
        $query->whereAny('academic_session_id', $request->academic_session_id);
        $query->whereAny('institution_id', $institution_id);
        $query->whereAny('campus_id', $request->campus_id);
        $query->whereAny('shift_id', $request->shift_id);
        $query->whereAny('medium_id', $request->medium_id);
        $query->whereAny('academic_class_id', $request->academic_class_id);
        $query->whereAny('group_id', $request->group_id);
        $query->whereAny('section_id', $request->section_id);

        if (auth()->user()->type == 'Teacher') {
            $teacherClasses = TeacherSubjectAssign::where('admin_id', auth()->id())
                ->select('medium_id', 'academic_class_id')
                ->get();

            if ($teacherClasses->isNotEmpty()) {
                $query->where(function ($q) use ($teacherClasses) {
                    foreach ($teacherClasses as $class) {
                        $q->orWhere(function ($subQ) use ($class) {
                            $subQ->where('medium_id', $class->medium_id)
                                ->where('academic_class_id', $class->academic_class_id);
                        });
                    }
                });
            } else {
                // no assigned class -> return empty
                $query->whereRaw('1 = 0');
            }
        }


        $datas = $query->paginate($request->pagination);
        return new Resource($datas);
    }


    /**
     * Students for marks entry data format
     *
     * @return \Illuminate\Http\Response
     */

    public function studentsForMarksEntry(Request $request)
    {
        $subjectID      = $request->subject_id;
        $examID         = $request->exam_id;
        $resultID       = $request->result_id;
        $resultData     = null;
        $pluckStudents  = [];

        $filters = [
            'institution_id'       => (int) $request->institution_id,
            'academic_session_id'  => (int) $request->academic_session_id,
            'campus_id'            => (int) $request->campus_id,
            'shift_id'             => (int) $request->shift_id,
            'medium_id'            => (int) $request->medium_id,
            'group_id'             => (int) $request->group_id,
            'section_id'           => (int) $request->section_id,
            'academic_class_id'    => (int) $request->academic_class_id,
            'status'               => 'active',
        ];

        $students = Student::select('id', 'name_en', 'software_id')
            ->with('profile')
            ->orderBy('software_id', 'asc')
            ->where($filters)
            ->when(!empty($pluckStudents), function ($q) use ($pluckStudents) {
                $q->whereNotIn('id', $pluckStudents);
            })->get();

        $subjectAssign = PrimarySubjectAssign::where([
            'institution_id'    => $request->institution_id,
            'medium_id'         => $request->medium_id,
            'academic_class_id' => $request->academic_class_id,
        ])->first();

        if (!$subjectAssign) {
            return response()->json(['message' => 'Subject not assign for this class'], 422);
        }

        $subjectMarks = $subjectAssign->details()->with('subject')->where('subject_id', $subjectID)->first();
        if (!$subjectMarks) {
            return response()->json(['message' => 'Subject not assign for this class'], 422);
        }

        $exam = Exam::find($examID);
        $classTestId = $exam->class_test_exam_id;
        $classTest = PrimaryClassTestResult::where([
            'academic_session_id' => $request->academic_session_id,
            'institution_id'      => $request->institution_id,
            'campus_id'           => $request->campus_id,
            'shift_id'            => $request->shift_id,
            'medium_id'           => $request->medium_id,
            'group_id'            => $request->group_id,
            'section_id'          => $request->section_id,
            'academic_class_id'   => $request->academic_class_id,
            'exam_id'             => $classTestId,
            'status'              => 'draft',
        ])->first();

        $details = $this->marksFormat($students, $subjectMarks, $classTest, $resultID);

        usort($details, function ($a, $b) {
            $rollA = $a['student']['roll_number'] ?? '';
            $rollB = $b['student']['roll_number'] ?? '';
            if ($rollA === $rollB) return 0;
            if (empty($rollA)) return 1;
            if (empty($rollB)) return -1;
            return $rollA - $rollB;
        });

        return response()->json([
            'details' => $details,
            'class_test_marks_added' => !empty($classTest) ? 1 : 0,
            'classTest' => $classTest
        ], 200);
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('layouts.backend_app');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if ($this->validateCheck($request)) {
            try {
                $data = $request->all();

                $result = PrimaryResult::where([
                    'academic_session_id' => $request->academic_session_id,
                    'institution_id' => $request->institution_id,
                    'campus_id' => $request->campus_id,
                    'shift_id' => $request->shift_id,
                    'medium_id' => $request->medium_id,
                    'academic_class_id' => $request->academic_class_id,
                    'group_id' => $request->group_id,
                    'section_id' => $request->section_id,
                    'exam_id' => $request->exam_id,
                ])->first();

                if (empty($result)) {
                    $result = PrimaryResult::create($data);
                }

                return response()->json(['message' => 'Create Successfully!', 'id' => $result->id], 200);
            } catch (Exception $ex) {
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\PrimaryResult  $primaryResult
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, PrimaryResult $primaryResult)
    {
        if ($request->format() == 'html') {
            return view('layouts.backend_app');
        }

        $item = PrimaryResult::with('details.marks', 'details.student')->find($primaryResult->id);
        return $item;
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\PrimaryResult  $primaryResult
     * @return \Illuminate\Http\Response
     */
    public function edit(PrimaryResult $primaryResult)
    {
        return view('layouts.backend_app');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\PrimaryResult  $primaryResult
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, PrimaryResult $primaryResult)
    {
        if ($this->validateCheck($request, $primaryResult->id)) {
            try {
                $subject = $request->subject;
                $details = $request->details;
                $marks = $details['marks'][0] ?? [];
                unset($details['marks'], $details['student']);

                // Validate marks data exists
                if (empty($marks)) {
                    return response()->json(['error' => 'Marks data is required'], 422);
                }

                // Ensure required mark fields exist with default 0
                $marks = array_merge([
                    'ct_mark' => 0,
                    'cq_mark' => 0,  // Ensure CQ mark exists
                    'mcq_mark' => 0,
                ], $marks);

                // pass marks
                $passMarks = [
                    "ct_pass" => $subject['ct_pass_mark'] ?? 0,
                    "cq_pass" => $subject['cq_pass_mark'] ?? 0,  // Ensure CQ pass mark exists
                    "mcq_pass" => $subject['mcq_pass_mark'] ?? 0,
                ];

                if ($primaryResult) {
                    // Update or create result details
                    $resultDetails = $primaryResult->details()->updateOrCreate(
                        ['primary_result_id' => $primaryResult->id, 'student_id' => $details['student_id']],
                        $details
                    );

                    if ($resultDetails) {
                        // Check if subject is fourth subject
                        $subjectAssign = PrimarySubjectAssign::where([
                            'institution_id'    => $primaryResult->institution_id,
                            'medium_id'         => $primaryResult->medium_id,
                            'academic_class_id' => $primaryResult->academic_class_id,
                        ])->first();

                        $checkFourthSubject = $subjectAssign->details()
                            ->where('subject_id', $request->subject_id)
                            ->where('fourth_subject', 1)
                            ->first();

                        // Prepare marks data
                        $marksData = [
                            'subject_id' => $request->subject_id,
                            'pass_marks' => $passMarks,
                            'fourth_subject' => !empty($checkFourthSubject) ? 1 : 0,
                            'ct_mark' => floatval($marks['ct_mark']),
                            'cq_mark' => floatval($marks['cq_mark']),
                            'mcq_mark' => floatval($marks['mcq_mark']),
                            'obtained_mark' => floatval($marks['obtained_mark']),
                            'total_mark' => floatval($marks['total_mark']),
                            'primary_result_details_id' => $resultDetails->id
                        ];


                        // Update or create marks record
                        $existingMark = $resultDetails->marks()->where('subject_id', $request->subject_id)->first();

                        if (!$existingMark) {
                            $existingMark = new \App\Models\Result\PrimaryResultMarks();
                            $existingMark->primary_result_details_id = $resultDetails->id;
                            $existingMark->subject_id = $request->subject_id;
                        }

                        // Update fields
                        $existingMark->ct_mark = floatval($marks['ct_mark']);
                        $existingMark->cq_mark = floatval($marks['cq_mark']);
                        $existingMark->mcq_mark = floatval($marks['mcq_mark']);
                        $existingMark->obtained_mark = floatval($marks['obtained_mark']);
                        $existingMark->total_mark = floatval($marks['total_mark']);
                        $existingMark->pass_marks = $passMarks;
                        $existingMark->fourth_subject = !empty($checkFourthSubject) ? 1 : 0;

                        $existingMark->save();

                        return response()->json([
                            'message' => 'Update Successfully!',
                        ], 200);
                    }
                }

                return response()->json(['error' => 'Result not found'], 404);
            } catch (Exception $ex) {
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\PrimaryResult  $primaryResult
     * @return \Illuminate\Http\Response
     */
    public function destroy(PrimaryResult $primaryResult)
    {
        if ($primaryResult->status == 'deactive') {
            $primaryResult->delete();
        } else {
            $primaryResult->update(['status' => 'deactive']);
        }
        return response()->json(['message' => 'Delete Successfully!'], 200);
    }

    /**
     * Published result
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function published(Request $request)
    {
        $result = PrimaryResult::find($request->result_id);

        $status =  $result->status == 'draft' ? 'published' : 'draft';
        $arr = [
            'status' => $status,
            'published_date' => $request->published_date
        ];

        $msg = $result->status == 'draft' ? 'Published' : 'Unpublished';
        if ($result->update($arr)) {
            return response()->json(['message' => "{$msg} Successfully!"], 200);
        } else {
            return response()->json(['error' => "{$msg} Unsuccessfully!"], 200);
        }
    }

    /**
     * Sync result
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\PrimaryResult $primaryResult
     * @return \Illuminate\Http\Response
     */
    public function syncResult(Request $request, PrimaryResult $primaryResult, $convert)
    {
        if ($primaryResult) {
            $primaryResult->load('details');

            if ($request->subject_id) {
                $this->studnentMarkEntry($primaryResult, $request->subject_id);
                return response()->json(['message' => 'Student Marks Sync Successfully!'], 200);
            }

            $this->resultMarksSync($primaryResult, $convert);
            $this->resultDetailsSync($primaryResult);
            $this->highestMarkSync($primaryResult);
            $this->meritPositionSync($primaryResult);
            $this->meritPositionSync($primaryResult, 'merit_position_in_class');
            $this->meritPositionSync($primaryResult, 'merit_position_in_section');

            return response()->json(['message' => 'Result Sync Successfully!'], 200);
        }

        return response()->json(['message' => 'Result Sync Unsuccessfully!'], 200);
    }

    /**
     * Validate form field.
     *
     * @return \Illuminate\Http\Response
     */
    public function validateCheck($request, $id = null)
    {
        return true;
        return $request->validate([
            //ex: 'name' => 'required|email|nullable|date|string|min:0|max:191',
        ], [
            //ex: 'name' => "This name is required" (custom message)
        ]);
    }
}


// $exam_id = Exam::where('class_test_exam_id', $examID)->value('id');
//         Log::info("Fetched Exam ID", ['exam_id' => $exam_id]);

//         foreach ($students as $student) {
//             Log::info("Processing student", ['student_id' => $student->id, 'student_name' => $student->name ?? 'N/A']);

//             $mark_info = PrimaryClassTestResultMarks::where([
//                 'student_id' => $student->id,
//                 'exam_id' => $exam_id,
//                 'subject_id' => $subjectID,
//             ])->first();

//             if ($mark_info) {
//                 Log::info("Mark found for student", [
//                     'student_id' => $student->id,
//                     'mark' => $mark_info->mark
//                 ]);
//                 $student->mark_info = $mark_info->mark;
//             } else {
//                 Log::info("No mark found for student", [
//                     'student_id' => $student->id
//                 ]);
//             }
//         }
