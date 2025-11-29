<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Base\BaseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Resource;
use App\Models\Calender;
use Illuminate\Database\Console\Migrations\BaseCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CalenderController extends BaseController
{
    public function index(Request $request)
    {
        $query = Calender::with('institution')->latest('id');

        if ($request->has('institution_id') && !empty($request->institution_id)) {
            $query->where('institution_id', $request->institution_id);
        }

        $datas = $query->paginate($request->pagination);
        return new Resource($datas);
    }

    public function store(Request $request)
    {
        $request->validate([
            // 'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);
        // dd('heat');

        try {
            $data = $request->only('title', 'institution_id', 'file_type');

            if ($request->hasFile('file')) {
                $data['file'] = $this->upload($request->file('file'), 'calender', null);
            }

            $bus = Calender::create($data);

            Artisan::call('cache:clear');

            return response()->json(['message' => 'Calender created successfully!', 'id' => $bus->id], 200);
        } catch (\Exception $ex) {
            return response()->json(['exception' => $ex->getMessage()], 422);
        }
    }

    public function show(Request $request, Calender $calender)
    {
        // if ($request->format() == 'html') {
        //     return view('layouts.backend_app');
        // }

        $data = $calender;
        return $data;
    }

    public function edit(Calender $Calender)
    {
        return $Calender;
        // return view('layouts.backend_app');
    }

    public function update(Request $request, Calender $calender)
    {
        if ($this->validateCheck($request, $calender->id)) {
            try {
                $data = $request->all();

                if ($request->hasFile('file')) {
                    // New file uploaded
                    $data['file'] = $this->upload($request->file('file'), 'calender', $calender->file);
                } elseif ($request->has('existing_file')) {
                    // Use existing file path
                    $data['file'] = $request->existing_file;
                } else {
                    $data['file'] = null;
                }

                $calender->update($data);

                Artisan::call('cache:clear');
                return response()->json(['message' => 'Update Successfully!'], 200);
            } catch (\Exception $ex) {
                return response()->json(['exception' => $ex->getMessage()], 422);
            }
        }
    }


    public function destroy(Calender $calender)
    {

        // Delete the calender record
        if ($calender->delete()) {
            Artisan::call('cache:clear');
            return response()->json(['message' => 'Delete Successfully!'], 200);
        } else {
            return response()->json(['error' => 'Delete Unsuccessfully!'], 200);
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
