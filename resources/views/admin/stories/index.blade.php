@extends('layouts.admin')

@section('title', 'Manage Success Stories')
@section('page-title', 'Success Stories')

@section('content')

<div class="space-y-6">
    
    <div class="bg-white border border-gray-100 shadow-sm rounded-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div>
                <h3 class="text-lg font-bold text-gray-900">All Success Stories</h3>
                <p class="text-sm text-gray-500 mt-0.5">Manage and moderate user-submitted success stories.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="text-xs text-gray-500 uppercase bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Couple</th>
                        <th class="px-6 py-4 font-semibold">Wedding Date</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 font-semibold">Featured</th>
                        <th class="px-6 py-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($stories as $story)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900">{{ $story->userOne->name ?? 'User' }} & {{ $story->userTwo->name ?? 'User' }}</span>
                                    <span class="text-xs text-gray-500 mt-0.5 truncate max-w-xs">{{ Str::limit($story->story_text, 50) }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $story->wedding_date ? \Carbon\Carbon::parse($story->wedding_date)->format('M d, Y') : 'Not Set' }}
                            </td>
                            <td class="px-6 py-4">
                                @if($story->is_published)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-green-50 text-green-700 text-xs font-semibold border border-green-200">
                                        Published
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-yellow-50 text-yellow-700 text-xs font-semibold border border-yellow-200">
                                        Pending Review
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($story->is_featured)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-yellow-50 text-yellow-600 text-xs font-bold border border-yellow-200">
                                        <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                        Featured
                                    </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    @if(!$story->is_published)
                                    <form action="{{ route('admin.stories.publish', $story->id) }}" method="POST" onsubmit="return confirm('Publish this story on the public site?');">
                                        @csrf @method('PATCH')
                                        <button class="text-green-600 hover:text-green-800 font-semibold text-xs">Approve & Publish</button>
                                    </form>
                                    @endif

                                    @if($story->is_published)
                                    <form action="{{ route('admin.stories.feature', $story->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button class="text-yellow-600 hover:text-yellow-800 font-semibold text-xs">
                                            {{ $story->is_featured ? 'Unfeature' : 'Feature' }}
                                        </button>
                                    </form>
                                    @endif

                                    <form action="{{ route('admin.stories.destroy', $story->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this story?');">
                                        @csrf @method('DELETE')
                                        <button class="text-red-500 hover:text-red-700 font-semibold text-xs">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                No success stories have been submitted yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($stories->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            {{ $stories->links() }}
        </div>
        @endif
    </div>
</div>

@endsection
