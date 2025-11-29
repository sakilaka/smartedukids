<?php

/**
 * @OSHIT SUTRA DHAR
 */

namespace App\Http\Controllers\Backend\Student;

use App\Helpers\GlobalHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Resource;
use App\Imports\StudentImport;
use App\Models\Student;
use App\Traits\SMSTrait;
use Exception;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use App\Models\Guardian;
use App\Models\StudentProfile;
use App\Models\MasterSetup\Institution;
use App\Models\StudentDiscount;
use App\Models\AdmitCard;
use App\Traits\ImageUpload;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    use SMSTrait, ImageUpload;

    // for image upload
    protected $withDateFolder = true;
    protected $resize = [300, 300];

    /**
     * Display a listing of the resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $institution_id = Institution::current() ?? $request->institution_id;

        $query = Student::query();
        $query->whereAny('institution_id', $institution_id);
        $query->whereSub('academic_class', 'institution_category_id', $request->institution_category_id);
        $query->whereAny('academic_session_id', $request->academic_session_id);
        $query->whereAny('campus_id', $request->campus_id);
        $query->whereAny('shift_id', $request->shift_id);
        $query->whereAny('medium_id', $request->medium_id);
        $query->whereAny('academic_class_id', $request->academic_class_id);
        $query->whereAny('group_id', $request->group_id);
        $query->whereAny('section_id', $request->section_id);
        $query->whereSub('profile', 'gender', $request->gender);
        $query->whereAny('status', $request->status);

        if (in_array($request->field_name, ['roll_number'])) {
            $query->whereSubLike('profile', $request->field_name, $request->value);
        } else if (in_array($request->field_name, ['guardian_mobile'])) {
            $query->whereSubLike('guardian', 'mobile', $request->value);
        } else {
            $query->whereLike($request->field_name, $request->value);
        }

        if (!empty($request->allData)) {
            if ($request->discountStudent || $request->discount_type) {
                $query->with(['discounts' => function ($subQuery) use ($request) {
                    if (!$request->discount_type) {
                        $subQuery->whereAny('account_head_id', $request->account_head_id);
                    }

                    $subQuery->where([
                        'institution_id' => $request->institution_id,
                        'academic_session_id' => $request->academic_session_id,
                        'academic_class_id' => $request->academic_class_id
                    ]);
                }]);
            }

            if ($request->discount_type) {
                $query->whereHas('discounts', function ($subQuery) use ($request) {
                    $subQuery->whereAny('account_head_id', $request->account_head_id);
                    $subQuery->where([
                        'institution_id' => $request->institution_id,
                        'academic_session_id' => $request->academic_session_id,
                        'academic_class_id' => $request->academic_class_id
                    ]);
                    $subQuery->where('amount', '>', 0);
                });
            }

            return $query->with(
                'guardian:id,name_en,mobile',
                'profile:student_id,roll_number,profile'
            )->select('id', 'guardian_id', 'software_id', 'name_en', 'status')->orderBy(
                StudentProfile::select('roll_number')->whereColumn('student_profiles.student_id', 'students.id'),
                'asc'
            )
                ->get();
        } else {
            $query->with(
                'profile',
                'guardian',
                'academic_session',
                'campus',
                'shift',
                'medium',
                'academic_class',
                'group',
                'section',
            )
                ->oldest('academic_class_id')
                ->orderBy(
                    StudentProfile::select('roll_number')->whereColumn('student_profiles.student_id', 'students.id'),
                    'asc'
                );

            $datas = $query->paginate($request->pagination);
            return new Resource($datas);
        }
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
                DB::beginTransaction();

                $data       = json_decode($request->data, true);
                $profileData  = $data['profile'];
                $guardianData = $data['guardian'];
                unset($data['profile'], $data['guardian']);

                // create guardian
                $guardian = Guardian::firstOrCreate(['mobile' => $guardianData['mobile']], $guardianData);

                // create student
                $data['software_id'] = GlobalHelper::generate_id(Student::class, 'software_id', [
                    'conditions' => ['institution_id' => $data['institution_id']],
                    'pad_length' => 5,
                    'prefix'     => $data['institution_id'],
                ]);

                $data['status']     = 'active';
                $data['guardian_id'] = $guardian->id;
                $data['name_en']    = strtoupper($request->name_en);

                $student = Student::create($data);

                // create profile
                if ($request->hasFile('image')) {
                    $institutionName = Str::slug(Institution::where('id', $data['institution_id'])->value('short_name'));
                    $path = "{$institutionName}/student-profile";
                    $profileData['profile'] = $this->upload($request->file('image'), $path);
                }

                $profileData['fathers_name_en'] = strtoupper($profileData['fathers_name_en'] ?? '');
                $profileData['mothers_name_en'] = strtoupper($profileData['mothers_name_en'] ?? '');

                $student->profile()->create($profileData);

                DB::commit();
                // Send SMS
                if ($student) {
                    // $this->sendSms($student->mobile, 'StudentCreate', ['password' => $request->password ?? ''], $student);
                }
                return response()->json(['message' => 'Student create successfully!', 'id' => $student->id ?? ''], 200);
            } catch (Exception $ex) {
                DB::rollBack();
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Student  $student
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, Student $student)
    {
        if ($request->format() == 'html') {
            return view('layouts.backend_app');
        }
        $student->load([
            'profile',
            'guardian',
            'institution',
            'academic_session',
            'shift',
            'campus',
            'medium',
            'group',
            'section',
            'academic_class',
            'promoted',
        ]);
        return $student;
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Student  $student
     * @return \Illuminate\Http\Response
     */
    public function edit(Student $student)
    {
        return view('layouts.backend_app');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Student  $student
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Student $student)
    {
        if ($this->validateCheck($request, $student->id)) {
            try {
                DB::beginTransaction();

                $image      = $request->file('image');
                $data       = json_decode($request->data, true);
                $profileData  = $data['profile'];
                $guardianData = $data['guardian'];
                unset($data['profile'], $data['guardian']);

                // update guardian
                $guardian = Guardian::find($data['guardian_id']);
                if ($guardian->mobile == $guardianData['mobile']) {
                    $guardian->update($guardianData);
                } else {
                    $guardian = Guardian::firstOrCreate(
                        ['mobile' => $guardianData['mobile']],
                        $guardianData
                    );
                }

                // update student
                $data['guardian_id']    = $guardian->id;
                $data['name_en']        = strtoupper($request->name_en);
                $student->update($data);

                // update profile
                $profile = StudentProfile::where('student_id', $student->id)->first();
                if ($request->hasFile('image')) {
                    $institutionName = Str::slug(Institution::where('id', $data['institution_id'])->value('short_name'));
                    $path = "{$institutionName}/student-profile";
                    $profileData['profile'] = $this->upload($image, $path, $profile->profile);
                } else {
                    $profileData['profile'] = $this->getOriginalPath($profile->profile);
                }

                $profileData['fathers_name_en'] = strtoupper($profileData['fathers_name_en'] ?? '');
                $profileData['mothers_name_en'] = strtoupper($profileData['mothers_name_en'] ?? '');

                $profile->update($profileData);

                DB::commit();
                return response()->json(['message' => 'Update Successfully!'], 200);
            } catch (Exception $ex) {
                DB::rollBack();
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Student  $student
     * @return \Illuminate\Http\Response
     */
    public function destroy(Student $student, Request $request)
    {
        if (!empty($request->bulk_id)) {
            $ids = json_decode($request->bulk_id, true);
            Student::whereIn('id', $ids)->update(['status' => 'deactive']);
            return response()->json(['message' => 'Delete Successfully!'], 200);
        }

        if ($student->update(['status' => 'deactive'])) {
            return response()->json(['message' => 'Delete Successfully!'], 200);
        } else {
            return response()->json(['error' => 'Delete Unsuccessfully!'], 200);
        }
    }

    /**
     * Discount Student
     *
     * @return \Illuminate\Http\Response
     */
    public function discount(Request $request)
    {
        try {
            DB::beginTransaction();

            $student   = Student::find($request->student_id);
            $commonArr = [
                'institution_id' => $student->institution_id,
                'academic_session_id' => $student->academic_session_id,
                'academic_class_id' => $student->academic_class_id,
                'account_head_id' => $request->account_head_id,
                'student_id' => $request->student_id,
            ];


            if ($request->discount == 0) {
                DB::commit();
                StudentDiscount::where($commonArr)->delete();
                return response()->json(['message' => 'Discount delete successfully!'], 200);
            }

            $data = $commonArr;
            $data['amount'] = $request->discount;

            StudentDiscount::updateOrCreate($commonArr, $data);

            DB::commit();
            return response()->json(['message' => 'Discount successfully!'], 200);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['exception' => $ex->getMessage()], 422);
        }
    }

    /**
     * import from excel
     *
     * @return \Illuminate\Http\Response
     */
    public function import(Request $request)
    {
        try {
            $data = $request->except('excel');
            Excel::import(new StudentImport($data), $request->file('excel'));

            return response()->json(['message' => 'Import Successfully!'], 200);
        } catch (Exception $ex) {
            return response()->json(['exception' => $ex->getMessage()], 422);
        }
    }

    public function downloadBulkAdminAdmit(Request $request)
    {
        $searchParams = json_decode($request->search_params, true);
        // dd($searchParams);
        if (empty($searchParams)) return back();

        // Load student data with necessary relationships
        $students = Student::with([
            'institution',
            'profile',
            'academic_session',
            'academic_class'
        ])->where('status', 'active')
            ->when(!empty($searchParams['academic_session_id']), function ($query) use ($searchParams) {
                $query->where('academic_session_id', $searchParams['academic_session_id']);
            })
            ->when(!empty($searchParams['institution_id']), function ($query) use ($searchParams) {
                $query->where('institution_id', $searchParams['institution_id']);
            })
            ->when(!empty($searchParams['campus_id']), function ($query) use ($searchParams) {
                $query->where('campus_id', $searchParams['campus_id']);
            })
            ->when(!empty($searchParams['shift_id']), function ($query) use ($searchParams) {
                $query->where('shift_id', $searchParams['shift_id']);
            })
            ->when(!empty($searchParams['medium_id']), function ($query) use ($searchParams) {
                $query->where('medium_id', $searchParams['medium_id']);
            })
            ->when(!empty($searchParams['academic_class_id']), function ($query) use ($searchParams) {
                $query->where('academic_class_id', $searchParams['academic_class_id']);
            })
            ->when(!empty($searchParams['group_id']), function ($query) use ($searchParams) {
                $query->where('group_id', $searchParams['group_id']);
            })
            ->when(!empty($searchParams['section_id']), function ($query) use ($searchParams) {
                $query->where('section_id', $searchParams['section_id']);
            })
            ->when(!empty($searchParams['gender']), function ($query) use ($searchParams) {
                $query->whereHas('profile', function ($q) use ($searchParams) {
                    $q->where('gender', $searchParams['gender']);
                });
            })
            ->get();



        // dd($students);
        // foreach ($students as $key => $value) {
        //     dd($value->profile);
        // }
        $students = $students->sortBy(function ($student) {
            return $student->profile->roll_number ?? 0;
        })->values();


        // Generate PDF with all students
        $pdf = Pdf::loadView('pdf.admin_admit_card', compact('students', 'searchParams'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('admit_card.pdf');
    }

    public function downloadBulkSeatCard(Request $request)
    {
        $searchParams = json_decode($request->search_params, true);
        // dd($searchParams);
        if (empty($searchParams)) return back();

        // Load student data with necessary relationships
        $students = Student::with([
            'institution',
            'profile',
            'academic_session',
            'academic_class'
        ])->where('status', 'active')
            ->when(!empty($searchParams['academic_session_id']), function ($query) use ($searchParams) {
                $query->where('academic_session_id', $searchParams['academic_session_id']);
            })
            ->when(!empty($searchParams['institution_id']), function ($query) use ($searchParams) {
                $query->where('institution_id', $searchParams['institution_id']);
            })
            ->when(!empty($searchParams['campus_id']), function ($query) use ($searchParams) {
                $query->where('campus_id', $searchParams['campus_id']);
            })
            ->when(!empty($searchParams['shift_id']), function ($query) use ($searchParams) {
                $query->where('shift_id', $searchParams['shift_id']);
            })
            ->when(!empty($searchParams['medium_id']), function ($query) use ($searchParams) {
                $query->where('medium_id', $searchParams['medium_id']);
            })
            ->when(!empty($searchParams['academic_class_id']), function ($query) use ($searchParams) {
                $query->where('academic_class_id', $searchParams['academic_class_id']);
            })
            ->when(!empty($searchParams['group_id']), function ($query) use ($searchParams) {
                $query->where('group_id', $searchParams['group_id']);
            })
            ->when(!empty($searchParams['section_id']), function ($query) use ($searchParams) {
                $query->where('section_id', $searchParams['section_id']);
            })
            ->when(!empty($searchParams['gender']), function ($query) use ($searchParams) {
                $query->whereHas('profile', function ($q) use ($searchParams) {
                    $q->where('gender', $searchParams['gender']);
                });
            })
            ->get();



        // dd($students);
        // foreach ($students as $key => $value) {
        //     dd($value->profile);
        // }

        $students = $students->sortBy(function ($student) {
            return $student->profile->roll_number ?? 0;
        })->values();


        // Generate PDF with all students
        $pdf = Pdf::loadView('pdf.seat_card', compact('students', 'searchParams'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('seat_card.pdf');
    }

    public function validateCheck($request, $id = null)
    {
        // return $request->validate([
        //     "academic_class_id"         => "required",
        //     "academic_session_id"       => "required",
        //     "academic_qualification_id" => "required",
        //     "student_type"              => "required",
        //     "name"                      => "required",
        //     "mobile"                    => "required|unique:students,mobile," . $id,
        //     "email"                     => "nullable|unique:students,email," . $id,
        // ]);

        return true;
    }

    public function admitIndex(Request $request)
    {
        try {
            // sanitize / cast inputs
            $pagination = (int) ($request->pagination ?? 10);
            $fieldName = $request->field_name;
            $value = $request->value;

            // allowed search fields to avoid arbitrary column names
            $allowedFields = ['name', 'issue_date', 'expired_date'];

            $query = AdmitCard::query();

            // Eager load relations (comment out temporarily if debugging)
            $query->with([
                'institution',
                'institutionCategory',
                'academicSession',
                'campus',
                'shift',
                'medium',
                'academicClass',
                'group',
                'section'
            ]);

            // Apply filters (use isset / !== null check)
            if ($request->filled('institution_id')) {
                $query->where('institution_id', $request->institution_id);
            }
            if ($request->filled('institution_category_id')) {
                $query->where('institution_category_id', $request->institution_category_id);
            }
            if ($request->filled('academic_session_id')) {
                $query->where('academic_session_id', $request->academic_session_id);
            }
            if ($request->filled('campus_id')) {
                $query->where('campus_id', $request->campus_id);
            }
            if ($request->filled('shift_id')) {
                $query->where('shift_id', $request->shift_id);
            }
            if ($request->filled('medium_id')) {
                $query->where('medium_id', $request->medium_id);
            }
            if ($request->filled('academic_class_id')) {
                $query->where('academic_class_id', $request->academic_class_id);
            }
            if ($request->filled('group_id')) {
                $query->where('group_id', $request->group_id);
            }
            if ($request->filled('section_id')) {
                $query->where('section_id', $request->section_id);
            }

            // Safe search: only run if value is present AND fieldName is allowed
            if (!is_null($value) && $value !== '' && in_array($fieldName, $allowedFields, true)) {
                if (in_array($fieldName, ['issue_date', 'expired_date'], true)) {
                    $query->whereDate($fieldName, $value);
                } else {
                    $query->where($fieldName, 'LIKE', '%' . $value . '%');
                }
            }


            // pagination (cast to int)
            $datas = $query->orderBy('created_at', 'desc')
                ->paginate($pagination);



            return response()->json([
                'data' => $datas->items(),
                'meta' => [
                    'current_page' => $datas->currentPage(),
                    'last_page' => $datas->lastPage(),
                    'per_page' => $datas->perPage(),
                    'total' => $datas->total(),
                    'from' => $datas->firstItem(),
                    'to' => $datas->lastItem(),
                ],
                'links' => [
                    'first' => $datas->url(1),
                    'last' => $datas->url($datas->lastPage()),
                    'prev' => $datas->previousPageUrl(),
                    'next' => $datas->nextPageUrl(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch admit cards',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function admitCreate()
    {
        return view('layouts.backend_app');
    }
    public function admitEdit()
    {
        return view('layouts.backend_app');
    }

    public function admitShow(Request $request, $id)
    {
        // dd('dd');
        if ($request->format() === 'html') {
            return view('layouts.backend_app');
        }

        $admitCard = AdmitCard::with([
            'institution',
            'academicClass',
            'campus',
            'shift',
            'medium',
            'group',
            'section'
        ])->findOrFail($id);

        // Make sure accessors work and return arrays
        $admitCard->depend_head_ids = $admitCard->depend_head_ids ?? [];
        $admitCard->depend_head_names = $admitCard->depend_head_names ?? [];

        return response()->json([
            'message' => 'admit card found',
            'data' => $admitCard
        ]);
    }


    public function admitStore(Request $request)
    {
        // dd('f');
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'institution_id' => 'required|exists:institutions,id',
                'exam_id' => 'required',
                'institution_category_id' => 'required|exists:institution_categories,id',
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'campus_id' => 'required|exists:campuses,id',
                'shift_id' => 'required|exists:shifts,id',
                'medium_id' => 'required|exists:mediums,id',
                'academic_class_id' => 'required|exists:academic_classes,id',
                'group_id' => 'nullable|exists:groups,id',
                'section_id' => 'nullable|exists:sections,id',
                'name' => 'required|string|max:255',
                'issue_date' => 'required',
                'expired_date' => 'required',
                'depend_head_ids' => 'required|array|min:1',
                'depend_head_ids.*' => 'exists:account_heads,id',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'errors' => $validator->errors(),
                    'message' => 'Validation failed'
                ], 422);
            }

            $validated = $validator->validated();

            // dd($validated);

            // Create admit card with depend_head_ids as JSON
            $admitCard = AdmitCard::create([
                'institution_id' => $validated['institution_id'],
                'exam_id' => $validated['exam_id'],
                'institution_category_id' => $validated['institution_category_id'],
                'academic_session_id' => $validated['academic_session_id'],
                'campus_id' => $validated['campus_id'],
                'shift_id' => $validated['shift_id'],
                'medium_id' => $validated['medium_id'],
                'academic_class_id' => $validated['academic_class_id'],
                'group_id' => $validated['group_id'] ?? null,
                'section_id' => $validated['section_id'] ?? null,
                'name' => $validated['name'],
                'issue_date' => $validated['issue_date'],
                'expired_date' => $validated['expired_date'],
                'depend_head_ids' => json_encode($validated['depend_head_ids']), // Store as JSON
                'status' => $validated['status'] ?? true,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Admit card created successfully',
                'data' => $admitCard
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to create admit card',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function admitUpdate(Request $request, $id)
    {
        // dd($request->all());
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'institution_id' => 'required|exists:institutions,id',
                'exam_id' => 'required',
                'institution_category_id' => 'required|exists:institution_categories,id',
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'campus_id' => 'required|exists:campuses,id',
                'shift_id' => 'required|exists:shifts,id',
                'medium_id' => 'required|exists:mediums,id',
                'academic_class_id' => 'required|exists:academic_classes,id',
                'group_id' => 'nullable|exists:groups,id',
                'section_id' => 'nullable|exists:sections,id',
                'name' => 'required|string|max:255',
                'issue_date' => 'required',
                'expired_date' => 'required',
                'depend_head_ids' => 'required|array|min:1',
                'depend_head_ids.*' => 'exists:account_heads,id',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'errors' => $validator->errors(),
                    'message' => 'Validation failed'
                ], 422);
            }

            $validated = $validator->validated();
            // dd($validated);


            $admitCard = AdmitCard::findOrFail($id);

            $admitCard->update([
                'institution_id' => $validated['institution_id'],
                'exam_id' => $validated['exam_id'],
                'institution_category_id' => $validated['institution_category_id'],
                'academic_session_id' => $validated['academic_session_id'],
                'campus_id' => $validated['campus_id'],
                'shift_id' => $validated['shift_id'],
                'medium_id' => $validated['medium_id'],
                'academic_class_id' => $validated['academic_class_id'],
                'group_id' => $validated['group_id'] ?? null,
                'section_id' => $validated['section_id'] ?? null,
                'name' => $validated['name'],
                'issue_date' => $validated['issue_date'],
                'expired_date' => $validated['expired_date'],
                'depend_head_ids' => json_encode($validated['depend_head_ids']),
                'status' => $validated['status'] ?? $admitCard->status,
            ]);

            $admitCard->refresh();


            DB::commit();

            return response()->json([
                'message' => 'Admit card updated successfully',
                'data' => $admitCard
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to update admit card',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function admitDestroy(Request $request, $id)
    {
        try {
            if ($id) {
                $admitCard = AdmitCard::find($id);
                $admitCard->delete();
                return response()->json(['message' => 'Admit Card deleted successfully!'], 200);
            }

            return response()->json(['error' => 'No Admit Card found to delete.'], 404);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to delete Admit Card',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
