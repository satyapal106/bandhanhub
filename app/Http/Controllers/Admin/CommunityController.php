<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Religion;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CommunityController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has("draw")) {
            $data = Community::with("religion")->select("communities.*");
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn("religion_name", function($row){
                    return $row->religion ? $row->religion->name : "N/A";
                })
                ->addColumn("action", function($row){
                    $editBtn = '<button class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-1.5 rounded-lg transition-colors mr-2 shadow-sm" onclick="editCommunity('.$row->id.')" title="Edit"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></button>';
                    $deleteBtn = '<button class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-1.5 rounded-lg transition-colors shadow-sm" onclick="deleteCommunity('.$row->id.')" title="Delete"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>';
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

        $query = Community::with("religion");

        if ($request->filled('religion_id')) {
            $query->where('religion_id', $request->religion_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('religion', function($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%");
                  });
            });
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
            $communities = $query->get();
        } else {
            $communities = $query->paginate((int)$perPage)->withQueryString();
        }

        $religions = Religion::active()->ordered()->get();
        return view("admin.master.communities", compact("religions", "communities"));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            "religion_id" => "required|exists:religions,id",
            "name" => "required|string|max:255",
            "sort_order" => "nullable|integer"
        ]);

        Community::create($validated);
        return response()->json(["success" => "Community created successfully."]);
    }

    public function edit(Community $community)
    {
        return response()->json($community);
    }

    public function update(Request $request, Community $community)
    {
        $validated = $request->validate([
            "religion_id" => "required|exists:religions,id",
            "name" => "required|string|max:255",
            "sort_order" => "nullable|integer"
        ]);

        $community->update($validated);
        return response()->json(["success" => "Community updated successfully."]);
    }

    public function destroy(Community $community)
    {
        $community->delete();
        return response()->json(["success" => "Community deleted successfully."]);
    }

    public function toggleStatus(Community $community)
    {
        $community->update(["is_active" => !$community->is_active]);
        return response()->json(["success" => "Status updated successfully."]);
    }
}
