<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducationField;
use App\Models\Qualification;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EducationFieldController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has("draw")) {
            $data = EducationField::with('qualification');
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn("qualification_name", function($row){
                    return $row->qualification ? $row->qualification->name : '-';
                })
                ->addColumn("action", function($row){
                    $editBtn = '<button class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-1.5 rounded-lg transition-colors mr-2 shadow-sm" onclick="editItem('.$row->id.')" title="Edit"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>';
                    $deleteBtn = '<button class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-1.5 rounded-lg transition-colors shadow-sm" onclick="deleteItem('.$row->id.')" title="Delete"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>';
                    return '<div class="flex justify-end items-center">' . $editBtn . $deleteBtn . '</div>';
                })
                ->addColumn("status", function($row){
                    $checked = $row->is_active ? "checked" : "";
                    return '<label class="relative inline-flex items-center cursor-pointer">
                              <input type="checkbox" class="sr-only peer" onchange="toggleStatus('.$row->id.')" '.$checked.'>
                              <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                            </label>';
                })
                ->rawColumns(["action", "status"])
                ->make(true);
        }

        $query = EducationField::with('qualification');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('qualification_id')) {
            $query->where('qualification_id', $request->qualification_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'name_asc':
                    $query->orderBy('name', 'asc');
                    break;
                case 'name_desc':
                    $query->orderBy('name', 'desc');
                    break;
                case 'latest':
                    $query->orderBy('id', 'desc');
                    break;
                case 'sort_order':
                default:
                    $query->ordered();
                    break;
            }
        } else {
            $query->ordered();
        }

        $perPage = $request->input('per_page', 10);
        if ($perPage === 'all') {
            $items = $query->get();
        } else {
            $items = $query->paginate((int)$perPage)->withQueryString();
        }

        $qualifications = Qualification::where('is_active', true)->orderBy('sort_order')->get();

        return view("admin.master.education_fields", compact("items", "qualifications"));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            "name" => "required|string|max:255",
            "qualification_id" => "nullable|exists:qualifications,id",
            "sort_order" => "nullable|integer"
        ]);

        EducationField::create($validated);
        return response()->json(["success" => "Record created successfully."]);
    }

    public function edit(EducationField $education_field)
    {
        $education_field->load('qualification');
        return response()->json($education_field);
    }

    public function update(Request $request, EducationField $education_field)
    {
        $validated = $request->validate([
            "name" => "required|string|max:255",
            "qualification_id" => "nullable|exists:qualifications,id",
            "sort_order" => "nullable|integer"
        ]);

        $education_field->update($validated);
        return response()->json(["success" => "Record updated successfully."]);
    }

    public function destroy(EducationField $education_field)
    {
        $education_field->delete();
        return response()->json(["success" => "Record deleted successfully."]);
    }

    public function toggleStatus(EducationField $education_field)
    {
        $education_field->update(["is_active" => !$education_field->is_active]);
        return response()->json(["success" => "Status updated successfully."]);
    }
}
