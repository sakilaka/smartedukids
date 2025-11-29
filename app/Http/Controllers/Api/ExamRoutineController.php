<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Base\BaseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Resource;
use App\Models\ExamRoutine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class ExamRoutineController extends BaseController
{
    public function index(Request $request)
    {
        $query = ExamRoutine::with('institution', 'academic_class')->latest('id');

        // Apply academic_class_id filter if provided
        if ($request->has('academic_class_id') && !empty($request->academic_class_id)) {
            $query->where('academic_class_id', $request->academic_class_id);
        }

        $datas = $query->paginate($request->pagination);

        return new Resource($datas);
    }

    
    public function store(Request $request)
    {
        $request->validate([
            'institution_id' => 'required|exists:institutions,id',
            'institution_category_id' => 'required|exists:institution_categories,id',
            'campus_id' => 'required|exists:campuses,id',
            'shift_id' => 'required|exists:shifts,id',
            'medium_id' => 'required|exists:mediums,id',
            'academic_class_id' => 'required|exists:academic_classes,id',
            'title' => 'required|string|max:255',
            'file_type' => 'required|in:Image,PDF',
            'file' => 'required|file',
        ]);

        try {
            $data = $request->only([
                'title',
                'institution_id',
                'institution_category_id',
                'campus_id',
                'shift_id',
                'medium_id',
                'academic_class_id',
                'file_type'
            ]);

            if ($request->hasFile('file')) {
                $data['file'] = $this->upload($request->file('file'), 'exam_routine', null);
            }

            $class = ExamRoutine::create($data);

            Artisan::call('cache:clear');

            return response()->json([
                'message' => 'Class Routine created successfully!',
                'id' => $class->id
            ], 200);
        } catch (\Exception $ex) {
            return response()->json([
                'message' => 'Failed to create Class Routine',
                'error' => config('app.debug') ? $ex->getMessage() : 'Internal server error'
            ], 422);
        }
    }

    public function show(Request $request, ExamRoutine $examR)
    {
        // if ($request->format() == 'html') {
        //     return view('layouts.backend_app');
        // }

        $data = $examR;
        // dd($data);

        return $data;
    }

    public function edit(ExamRoutine $ExamRoutine)
    {
        // return view('layouts.backend_app');
        return $ExamRoutine;
    }

    public function update(Request $request, ExamRoutine $examR)
    {
        if ($this->validateCheck($request, $examR->id)) {
            try {
                $data = $request->all();

                if ($request->hasFile('file')) {
                    // New file uploaded
                    $data['file'] = $this->upload($request->file('file'), 'exam_routine', $examR->file);
                } elseif ($request->has('existing_file')) {
                    $data['file'] = $request->existing_file;
                } else {
                    $data['file'] = null;
                }

                $examR->update($data);

                Artisan::call('cache:clear');
                return response()->json(['message' => 'Update Successfully!'], 200);
            } catch (\Exception $ex) {
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }


    public function destroy(ExamRoutine $examR)
    {
        try {

            $examR->delete();

            Artisan::call('cache:clear');
            return response()->json(['message' => 'Delete Successfully!'], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Delete Unsuccessful!',
                'exception' => $e->getMessage()
            ], 422);
        }
    }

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
