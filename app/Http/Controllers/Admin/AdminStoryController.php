<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuccessStory;

class AdminStoryController extends Controller
{

public function index()
    {
        $stories = SuccessStory::with(['userOne', 'userTwo'])->latest()->paginate(15);
        return view('admin.stories.index', compact('stories'));
    }

    public function publish(int $id)
    {
        SuccessStory::findOrFail($id)->update(['is_published' => true]);
        return back()->with('success', 'Story published successfully!');
    }

    public function feature(int $id)
    {
        $story = SuccessStory::findOrFail($id);
        $story->update(['is_featured' => !$story->is_featured]);
        return back()->with('success', 'Story featured status updated!');
    }

    public function destroy(int $id)
    {
        SuccessStory::findOrFail($id)->delete();
        return back()->with('success', 'Story removed.');
    }
}
