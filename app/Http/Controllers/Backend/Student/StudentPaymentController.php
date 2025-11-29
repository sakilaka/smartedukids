<?php

namespace App\Http\Controllers\Backend\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\FeeSetup;
use App\Models\FeeSetupDetails;
use App\Models\MasterSetup\Institution;
use App\Services\SSLCommerz\SslCommerzPayment;
use App\Models\Student;
use App\Models\TuitionFeeGenerateDetails;
use App\Services\FeesService;
use App\Services\Gateway\PaymentGatewayService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;

class StudentPaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function student(Request $request, FeesService $feesService)
    {
        $institution_id = Institution::current() ?? '';

        // Validate the search parameters
        $validated = $request->validate([
            'search_field' => 'required|in:software_id,roll,name,mobile',
            'search_value' => 'required|string'
        ]);

        $searchField = $request->search_field;
        $searchValue = $request->search_value;

        $student = Student::with(
            'profile:student_id,fathers_name_en,mothers_name_en',
            'shift',
            'campus',
            'group',
            'medium',
            'section',
            'academic_class',
        )
            ->select(
                'id',
                'institution_id',
                'academic_session_id',
                'software_id',
                'campus_id',
                'shift_id',
                'medium_id',
                'academic_class_id',
                'group_id',
                'section_id',
                'name_en'
            )
            ->whereAny('institution_id', $institution_id);

        // Apply different search conditions based on the selected field
        switch ($searchField) {
            case 'software_id':
                $student->where('software_id', $searchValue);
                break;

            case 'mobile':
                $student->where('mobile', $searchValue);
                break;

            case 'name':
                $student->where('name_en', 'LIKE', "%{$searchValue}%")
                    ->orWhere('name_bn', 'LIKE', "%{$searchValue}%");
                break;

            case 'roll':
                $student->whereHas('profile', function ($query) use ($searchValue) {
                    $query->where('roll_number', 'LIKE', "%{$searchValue}%");
                });
                break;
        }

        $student = $student->first();

        if (empty($student)) {
            return response()->json(['error' => "Student not found"], 201);
        }

        $discounts = [];
        if (!empty($student->discounts)) {
            $discounts = $student->discounts()->where('academic_session_id', $student->academic_session_id)->get();
        }

        $data['student_info'] = $student;
        $data['fees_lists'] = $feesService->dues($student);
        $data['paymentList'] = $feesService->tuitions($student);
        $data['discounts']  = $discounts;

        return $data;
    }

    public function paymentCash(Request $request)
    {
        // dd($request->all());
        $request_from = "web";
        $request->validate(['account_head_id' => 'required']);

        $exists = $this->isDependentPayments($request->id);
        if ($exists['status']) {
            return $this->sendError("You have to pay {$exists['head']} first {$exists['status']}", 400);
        }

        try {
            DB::beginTransaction();

            $student = Student::find($request->student_id);
            if (empty($student)) {
                return response()->json(['error' => "Student not found"], 404);
            }

            // ✅ Use same service as payment()
            $fees = $this->paymentService->fees($request, $student);

            // Find existing invoice
            $invoice = Invoice::where(Student::conditions($student))
                ->where('student_id', $student->id)
                ->where('account_head_id', $fees->account_head_id)
                ->where('status', '!=', 'success')
                ->first();

            if (!is_object($invoice)) {
                $invoice = Invoice::store($student->id, $fees);
            } else {
                $invoice->update([
                    'created_from'    => 'admin',
                    'discount_amount' => $request->discount_amount ?? 0,
                    'amount'          => $fees->amount,
                ]);
            }

            // ✅ Mark invoice as successful immediately (no gateway call)
            $invoice->update([
                'status'         => 'success',
                'payment_method' => 'Cash',
                'payment_date'   => now()->toDateString(),
            ]);


            $invoice->details()->update([
                'status' => 'success'
            ]);

            DB::commit();

            return $this->sendResponse($invoice, 200, "Cash payment recorded successfully");
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }


    public function payment(PaymentGatewayService $paymentGateway, Request $request)
    {
        $request_from = "web";
        $request->validate(['account_head_id' => 'required']);

        $exists = $this->isDependentPayments($request->id);
        if ($exists['status']) {
            return $this->sendError("You have to pay {$exists['head']} first {$exists['status']}", 400);
        }

        try {
            DB::beginTransaction();

            // Instead of finding student manually, get authenticated student
            $student = Student::find($request->student_id);
            if (empty($student)) {
                return response()->json(['error' => "Student not found"], 404);
            }

            // Centralized fee calculation
            $fees = $this->paymentService->fees($request, $student);

            // Check existing invoice or create new
            $invoice = Invoice::where(Student::conditions($student))
                ->where('student_id', $student->id)
                ->where('account_head_id', $fees->account_head_id)
                ->where('status', '!=', 'success')
                ->first();

            if (!is_object($invoice)) {
                $invoice = Invoice::store($student->id, $fees);
            } else {
                $invoice->update([
                    'created_from'     => 'admin',
                    'discount_amount'  => $request->discount_amount ?? 0,
                    'amount'           => $fees->amount,
                ]);
            }

            DB::commit();

            // Initialize payment gateway
            $response = $paymentGateway->initiate($invoice->id, $fees->gateway);

            if (!empty($response['invoice_number']) && !empty($response['order_id'])) {
                $invoice->update(['gateway_order_id' => $response['order_id']]);
            }

            // Handle app vs web response
            if ($request_from == 'app') {
                return $this->sendResponse($response['checkout_url'] ?? '', 200, "Please pay using your preferred payment method");
            }
            return $this->sendResponse($response, 200, "Please pay using your preferred payment method");
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    private function isDependentPayments($fees_details_id)
    {
        $status = true;
        $dependHead = "----";
        $student = auth()->user()->current_student;
        $conditions = Student::commonArr($student);
        $fees       = FeeSetupDetails::whereNotNull('depend_head_id')->find($fees_details_id);

        if (!empty($fees)) {
            $dependHead = $fees->depend_head->name_en ?? "----";
            $status     = Invoice::where($conditions)
                ->where('student_id', $student->id)
                ->where('account_head_id', $fees->depend_head_id)
                ->where('status', 'success')
                ->exists();
        }
        return [
            'status' => !$status ? true : false,
            'head' => $dependHead
        ];
    }
}
