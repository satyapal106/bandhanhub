@extends('emails.layout')

@section('title', 'Someone Viewed Your Profile - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Someone is interested in your profile! 👀
    </h2>
    <p>
        Hello {{ $profileOwner->name }},
    </p>
    <p>
        <strong>{{ $viewer->name }}</strong> recently visited and viewed your profile on BandhanHub Matrimony.
    </p>

    <div style="background-color: #FFF9F0; border-left: 4px solid #D4AF37; padding: 20px; border-radius: 8px; margin: 25px 0;">
        <h4 style="margin: 0 0 10px 0; color: #7A1315; font-size: 16px;">
            Visitor Profile:
        </h4>
        <p style="margin: 4px 0;"><strong>Name:</strong> {{ $viewer->name }}</p>
        @if($viewer->profile)
            <p style="margin: 4px 0;"><strong>Age:</strong> {{ $viewer->profile->age ?? 'N/A' }} Yrs</p>
            <p style="margin: 4px 0;"><strong>Location:</strong> {{ $viewer->profile->city ?? 'N/A' }}, {{ $viewer->profile->state ?? '' }}</p>
            <p style="margin: 4px 0;"><strong>Profession:</strong> {{ $viewer->profile->profession ?? 'N/A' }}</p>
            <p style="margin: 4px 0;"><strong>Education:</strong> {{ $viewer->profile->education_level ?? 'N/A' }}</p>
        @endif
    </div>

    <p>
        Check out their profile and send an Express Interest if you find them compatible!
    </p>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('visitors.index') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            View Visitor Profile &rarr;
        </a>
    </div>
@endsection
