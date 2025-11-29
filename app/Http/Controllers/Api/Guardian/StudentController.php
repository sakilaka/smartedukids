<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StudentRequest;
use App\Models\Student;
use App\Services\StudentService;
use App\Traits\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class StudentController extends Controller
{
    use ImageUpload;

    // for image upload
    protected $withDateFolder = true;
    protected $resize = [300, 300];

    protected $studentService;

    public function __construct(StudentService $studentService)
    {
        $this->studentService = $studentService;
    }

    /**
     * Students lists
     *
     * @return \Illuminate\Http\Response
     */
    function index()
    {
        $data['current_student_id'] = auth()->user()->current_student_id;
        $data['students'] = auth()->user()
            ->students()
            ->with('profile:student_id,profile', 'academic_class')
            ->select('id', 'academic_class_id', 'software_id', 'name_en')
            ->get();

        return $this->sendResponse($data);
    }


    function switchStudent(Request $request)
    {
        $student = auth()->user()->students()->where('id', $request->student_id)->first();
        throw_unless($student, NotFoundHttpException::class, 'No student found to change.');

        auth()->user()->update(['current_student_id' => $student->id]);

        $data = auth()->user()->loggedProfile();

        return $this->sendResponse($data, 200, 'Student switch successfully!');
    }

    /**
     * Get student profile
     *
     * @return \Illuminate\Http\Response
     */
    public function profile()
    {
        $studentID = auth()->user()->current_student_id;
        $data = $this->studentService->profile($studentID);

        return $this->sendResponse($data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Student $student
     * @return \Illuminate\Http\Response
     */
    public function update(StudentRequest $request)
    {
        try {
            DB::beginTransaction();
            $studentID = auth()->user()->current_student_id;

            $data = $request->validated();
            $profileData = $data['profile'];
            unset($data['profile']);

            $data['name_en'] = strtoupper($request->name_en);

            $student = Student::find($studentID);
            $student->update($data);

            // update profile
            if ($request->hasFile('image')) {
                $institutionName = Str::slug(auth()->user()->current_student->institution->short_name ?? '');
                $oldProfile = $student->profile->profile ?? '';
                $path = "{$institutionName}/student-profile";
                $profileData['profile'] = $this->upload($request->file('image'), $path, $oldProfile);
            }

            $profileData['fathers_name_en'] = strtoupper($profileData['fathers_name_en']);
            $profileData['mothers_name_en'] = strtoupper($profileData['mothers_name_en']);

            $student->profile()->update($profileData);

            DB::commit();
            return $this->sendResponse([], 200, 'Information Update Successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function examListsForAdmit(Request $request)
    {
        // Get unique exam_id from admit_cards table
        $examIds = AdmitCard::pluck('exam_id')->unique()->toArray();

        // If no exam IDs found, return empty array
        if (empty($examIds)) {
            return $this->sendResponse([]);
        }

        // Fetch matched exam records
        $data = Exam::whereIn('id', $examIds)->get();

        return $this->sendResponse($data);
    }

    public function admitCard(Request $request)
    {
        $student_id = auth()->user()->current_student->id ?? '';

        $data = AdmitCard::with([
            'academicSession',
            'institution',
            'campus',
            'shift',
            'medium',
            'academicClass',
            'group',
            'section',
            'exam',
        ])
            ->where('institution_id', $request->institution_id)
            ->where('academic_session_id', $request->academic_session_id)
            ->where('campus_id', $request->campus_id)
            ->where('shift_id', $request->shift_id)
            ->where('medium_id', $request->medium_id)
            ->where('academic_class_id', $request->academic_class_id)
            ->where('group_id', $request->group_id)
            ->where('section_id', $request->section_id)
            ->where('exam_id', $request->exam_id)
            ->first();

        if (!$data) {
            return $this->sendError("No Admit Card Found", [], 404);
        }

        // ✅ Decode depend head ids
        $accountHead = $data->depend_head_ids;

        // If no dependent heads → allow
        if (empty($accountHead)) {
            return $this->sendResponse($data);
        }

        $directHeads = array_filter($accountHead, fn($h) => $h != 4);

        if (!empty($directHeads)) {
            $directStatus = Invoice::where('student_id', $student_id)
                ->whereIn('account_head_id', $directHeads)
                ->pluck('status')
                ->toArray();

            // If any invoice not "success" → not eligible
            foreach ($directStatus as $st) {
                if ($st != 'success') {
                    return $this->sendError("No Admit Card Found", 404);
                }
            }
        }


        if (in_array(4, $accountHead)) {

            // Get issue date month (example: 2024-04-15 → month = 4)
            $issueMonth = Carbon::parse($data->issue_date)->format('n'); // Numeric month
            $sessionYear = Carbon::parse($data->issue_date)->format('Y');

            // Loop JAN → issue_date.month
            for ($m = 1; $m <= $issueMonth; $m++) {

                // Invoice IDs
                $invoiceIds = Invoice::where('student_id', $student_id)
                    ->where('academic_session_id', $request->academic_session_id)
                    ->where('campus_id', $request->campus_id)
                    ->where('shift_id', $request->shift_id)
                    ->where('medium_id', $request->medium_id)
                    ->where('academic_class_id', $request->academic_class_id)
                    ->where('group_id', $request->group_id)
                    ->where('section_id', $request->section_id)
                    ->pluck('id');

                if ($invoiceIds->isEmpty()) {
                    return $this->sendError("Not eligible — No invoices found for $sessionYear-$m.", 404);
                }

                // Check invoice_details for that month
                $invoiceDetail = InvoiceDetails::whereIn('invoice_id', $invoiceIds)
                    ->where('account_head_id', 4)
                    ->whereMonth('invoice_date', $m)
                    ->first();

                if (!$invoiceDetail || $invoiceDetail->status != 'success') {
                    $monthName = Carbon::create()->month($m)->format('F');
                    return $this->sendError("Not eligible — $monthName tuition fee unpaid.", 404);
                }
            }
        }
        return $this->sendResponse($data);
    }


    public function downloadAdmitCard(Request $request)
    {
        $student_id = auth()->user()->current_student->id ?? '';
        $student = Student::with('guardian')->find($student_id);
        $institution = Institution::find($student->institution_id);
        $category = $request->institution_category_id;

        // -----------------------------
        // SUBJECT LOAD FOR BOTH CATEGORY
        // -----------------------------
        $subject = [];

        if ($category == 1) {
            // Primary
            $subjectAssign = PrimarySubjectAssign::where('institution_id', $request->institution_id)
                ->where('academic_class_id', $request->academic_class_id)
                ->where('medium_id', $request->medium_id)
                ->first();

            if ($subjectAssign) {
                $subject = PrimarySubjectAssignDetails::with('subject')
                    ->where('primary_subject_assign_id', $subjectAssign->id)
                    ->get();
            }
        }

        if ($category == 2) {

            // Secondary
            $subjectAssign = SecondarySubjectAssign::where('institution_id', $request->institution_id)
                ->where('academic_class_id', $request->academic_class_id)
                ->where('medium_id', $request->medium_id)
                ->where('academic_group_id', $request->group_id)
                ->first();

            if ($subjectAssign) {
                $subject = SecondarySubjectAssignDetails::with('subject')
                    ->where('secondary_subject_assign_id', $subjectAssign->id)
                    ->get();
            }
        }

        // -----------------------------
        // ADMIT CARD MASTER DATA
        // -----------------------------
        $detail = AdmitCard::with([
            'academicSession',
            'institution',
            'campus',
            'shift',
            'medium',
            'academicClass',
            'group',
            'section',
            'exam',
        ])
            ->where('institution_id', $request->institution_id)
            ->where('academic_session_id', $request->academic_session_id)
            ->where('campus_id', $request->campus_id)
            ->where('shift_id', $request->shift_id)
            ->where('medium_id', $request->medium_id)
            ->where('academic_class_id', $request->academic_class_id)
            ->where('group_id', $request->group_id)
            ->where('section_id', $request->section_id)
            ->where('exam_id', $request->exam_id)
            ->first();

        // If no PDF requested, return JSON data
        if (empty($request->pdf)) {
            return $this->sendResponse([
                'admit_card' => $detail,
                'subjects'   => $subject
            ]);
        }

        // -----------------------------
        // PDF GENERATE
        // -----------------------------
        $storage_url = config('app.do_asset_url');
        $pdf = Pdf::loadView('pdf.admit_card_student', [
            'institution' => $institution,
            'student' => $student,
            'subject' => $subject,
            'detail' => $detail,
            'storage_url' => $storage_url
        ])->setPaper('a4', 'portrait');

        return $pdf->download("admit_card_student.pdf");
    }
}
