{{-- Shared Inbox Sub-Navigation Tabs Strip --}}
<div class="mb-6">
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1">
        
        {{-- 1. INTERESTS RECEIVED --}}
        <a href="{{ route('interests.received') }}"
           class="px-4 py-2.5 rounded-md text-xs font-bold tracking-wider uppercase transition-all duration-200 flex items-center gap-2 whitespace-nowrap border {{ (request()->routeIs('interests.received') || request()->routeIs('inbox.index')) && request('tab') !== 'filtered' ? 'bg-maroon text-white border-maroon shadow-sm' : 'bg-white text-maroon border-gray-300 hover:border-maroon hover:bg-cream/40 shadow-2xs' }}">
            <span>INTERESTS RECEIVED</span>
            @php $pendingRec = auth()->user()->receivedInterests()->where('status','pending')->count(); @endphp
            @if($pendingRec > 0)
            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ (request()->routeIs('interests.received') || request()->routeIs('inbox.index')) && request('tab') !== 'filtered' ? 'bg-white/20 text-white' : 'bg-darkgray text-white' }}">
                {{ $pendingRec }}
            </span>
            @endif
        </a>

        {{-- 2. ACCEPTED --}}
        <a href="{{ route('interests.accepted') }}"
           class="px-4 py-2.5 rounded-md text-xs font-bold tracking-wider uppercase transition-all duration-200 flex items-center gap-2 whitespace-nowrap border {{ request()->routeIs('interests.accepted') ? 'bg-maroon text-white border-maroon shadow-sm' : 'bg-white text-maroon border-gray-300 hover:border-maroon hover:bg-cream/40 shadow-2xs' }}">
            <span>ACCEPTED</span>
            @php $acceptedCount = auth()->user()->receivedInterests()->where('status','accepted')->count() + auth()->user()->sentInterests()->where('status','accepted')->count(); @endphp
            @if($acceptedCount > 0)
            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ request()->routeIs('interests.accepted') ? 'bg-white/20 text-white' : 'bg-darkgray text-white' }}">
                {{ $acceptedCount }}
            </span>
            @endif
        </a>

        {{-- 3. INTERESTS SENT --}}
        <a href="{{ route('interests.sent') }}"
           class="px-4 py-2.5 rounded-md text-xs font-bold tracking-wider uppercase transition-all duration-200 flex items-center gap-2 whitespace-nowrap border {{ request()->routeIs('interests.sent') ? 'bg-maroon text-white border-maroon shadow-sm' : 'bg-white text-maroon border-gray-300 hover:border-maroon hover:bg-cream/40 shadow-2xs' }}">
            <span>INTERESTS SENT</span>
            @php $sentCount = auth()->user()->sentInterests()->count(); @endphp
            @if($sentCount > 0)
            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ request()->routeIs('interests.sent') ? 'bg-white/20 text-white' : 'bg-darkgray text-white' }}">
                {{ $sentCount }}
            </span>
            @endif
        </a>

        {{-- 4. CONTACTS VIEWED --}}
        <a href="{{ route('visitors.index') }}"
           class="px-4 py-2.5 rounded-md text-xs font-bold tracking-wider uppercase transition-all duration-200 flex items-center gap-2 whitespace-nowrap border {{ request()->routeIs('visitors.*') ? 'bg-maroon text-white border-maroon shadow-sm' : 'bg-white text-maroon border-gray-300 hover:border-maroon hover:bg-cream/40 shadow-2xs' }}">
            <span>CONTACTS VIEWED</span>
        </a>

        {{-- 5. DECLINED/CANCELLED --}}
        <a href="{{ route('interests.declined') }}"
           class="px-4 py-2.5 rounded-md text-xs font-bold tracking-wider uppercase transition-all duration-200 flex items-center gap-2 whitespace-nowrap border {{ request()->routeIs('interests.declined') ? 'bg-maroon text-white border-maroon shadow-sm' : 'bg-white text-maroon border-gray-300 hover:border-maroon hover:bg-cream/40 shadow-2xs' }}">
            <span>DECLINED/CANCELLED</span>
            @php $declinedCount = auth()->user()->receivedInterests()->where('status','rejected')->count() + auth()->user()->sentInterests()->where('status','rejected')->count(); @endphp
            @if($declinedCount > 0)
            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ request()->routeIs('interests.declined') ? 'bg-white/20 text-white' : 'bg-darkgray text-white' }}">
                {{ $declinedCount }}
            </span>
            @endif
        </a>

        {{-- 6. FILTERED OUT --}}
        <a href="{{ route('interests.received', ['tab' => 'filtered']) }}"
           class="px-4 py-2.5 rounded-md text-xs font-bold tracking-wider uppercase transition-all duration-200 flex items-center gap-2 whitespace-nowrap border {{ request('tab') === 'filtered' ? 'bg-maroon text-white border-maroon shadow-sm' : 'bg-white text-maroon border-gray-300 hover:border-maroon hover:bg-cream/40 shadow-2xs' }}">
            <span>FILTERED OUT</span>
        </a>

    </div>
</div>
