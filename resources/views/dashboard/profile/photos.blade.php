@extends('layouts.dashboard')

@section('title', 'Photo Gallery')
@section('page-title', 'Photo Gallery')
@section('page-subtitle', 'Manage your profile photos — first photo is your profile picture')

@section('content')
<div class="animate-fadeIn">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Upload Section --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl border border-gold/10 p-6 sticky top-6">
                <h3 class="font-serif text-lg font-bold text-darkgray mb-4">Upload Photo</h3>
                <form method="POST" action="{{ route('profile.photos.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <div id="dropzone" class="border-2 border-dashed border-gold/30 rounded-xl p-8 text-center cursor-pointer hover:border-maroon transition-colors bg-cream/50" onclick="document.getElementById('photo-input').click()">
                        <div class="w-14 h-14 mx-auto mb-3 bg-maroon/10 rounded-full flex items-center justify-center">
                            <svg class="w-7 h-7 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-darkgray">Click to upload photo</p>
                        <p class="text-xs text-gray-400 mt-1">JPG, PNG, WebP up to 5MB</p>
                        <input type="file" id="photo-input" name="photo" accept="image/*" class="hidden" onchange="previewPhoto(this)">
                    </div>

                    <div id="preview-container" class="hidden mt-4">
                        <img id="photo-preview" class="w-full h-40 object-cover rounded-xl border border-gold/10">
                        <label class="flex items-center justify-center gap-2 mt-3 cursor-pointer">
                            <input type="checkbox" name="is_primary" value="1" checked class="w-4 h-4 rounded accent-maroon">
                            <span class="text-xs font-semibold text-darkgray">Set as Primary Profile Photo</span>
                        </label>
                    </div>

                    @error('photo')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="mt-4 w-full bg-gradient-to-r from-maroon to-[#b5193a] text-white font-bold py-3 rounded-xl hover:opacity-90 transition-opacity">
                        Upload Photo
                    </button>
                </form>

                <div class="mt-5 p-4 bg-cream rounded-xl">
                    <h4 class="text-xs font-bold text-darkgray uppercase tracking-wide mb-2">Photo Tips</h4>
                    <ul class="space-y-1 text-xs text-gray-500">
                        <li>✅ Clear face photo in good lighting</li>
                        <li>✅ Solo photos preferred</li>
                        <li>✅ Upload up to 10 photos</li>
                        <li>❌ No sunglasses or group photos</li>
                    </ul>
                </div>

                <p class="mt-3 text-xs text-gray-400 text-center">{{ $user->photos->count() }}/10 photos uploaded</p>
            </div>
        </div>

        {{-- Photo Grid --}}
        <div class="lg:col-span-2">
            <h3 class="font-serif text-lg font-bold text-darkgray mb-4">My Photos</h3>
            @if($user->photos->isEmpty())
            <div class="bg-white rounded-2xl border border-gold/10 p-16 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-cream rounded-full flex items-center justify-center">
                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="font-serif text-lg font-bold text-darkgray mb-2">No Photos Yet</h3>
                <p class="text-gray-500 text-sm">Profiles with photos get 10x more responses. Upload your first photo!</p>
            </div>
            @else
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                @foreach($user->photos as $photo)
                <div class="relative group bg-white rounded-2xl overflow-hidden border border-gold/10 shadow-sm">
                    <img src="{{ $photo->url }}" alt="Profile photo" class="w-full h-44 object-cover object-top">

                    {{-- Primary badge --}}
                    @if($photo->is_primary)
                    <div class="absolute top-2 left-2 bg-maroon text-white text-xs font-bold px-2 py-0.5 rounded-full">
                        ⭐ Primary
                    </div>
                    @endif

                    {{-- Actions (hover) --}}
                    <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-2">
                        @if(!$photo->is_primary)
                        <form method="POST" action="{{ route('profile.photos.primary', $photo->id) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="text-white text-xs bg-gold/80 hover:bg-gold px-3 py-1.5 rounded-full font-semibold transition-colors">
                                Set as Primary
                            </button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('profile.photos.delete', $photo->id) }}" onsubmit="return confirm('Delete this photo?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-white text-xs bg-red-600/80 hover:bg-red-600 px-3 py-1.5 rounded-full font-semibold transition-colors">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photo-preview').src = e.target.result;
            document.getElementById('preview-container').classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
