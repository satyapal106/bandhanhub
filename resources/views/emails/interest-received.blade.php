@extends('emails.layout')

@section('title', 'New Express Interest Received! - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        New Express Interest Received! 💖
    </h2>
    <p>
        Hello {{ $receiver->name }},
    </p>
    <p>
        Great news! <strong>{{ $sender->name }}</strong> has expressed interest in your profile on BandhanHub Matrimony.
    </p>

    <div style="background-color: #FFF9F0; border-left: 4px solid #D4AF37; padding: 20px; border-radius: 8px; margin: 25px 0;">
        <h4 style="margin: 0 0 10px 0; color: #7A1315; font-size: 16px;">
            Profile Overview:
        </h4>
        <p style="margin: 4px 0;"><strong>Name:</strong> {{ $sender->name }}</p>
        @if($sender->profile)
            <p style="margin: 4px 0;"><strong>Age:</strong> {{ $sender->profile->age ?? 'N/A' }} Yrs</p>
            <p style="margin: 4px 0;"><strong>Location:</strong> {{ $sender->profile->city }}, {{ $sender->profile->state }}</p>
            <p style="margin: 4px 0;"><strong>Profession:</strong> {{ $sender->profile->profession ?? 'N/A' }}</p>
            <p style="margin: 4px 0;"><strong>Education:</strong> {{ $sender->profile->education_level ?? 'N/A' }}</p>
        @endif
        @if(!empty($interest->message))
            <p style="margin: 12px 0 0 0; font-style: italic; color: #555; background: #FFF; padding: 10px; border-radius: 4px; border: 1px solid #EAE0D5;">
                "{{ $interest->message }}"
            </p>
        @endif
    </div>

    <p>
        Review their complete profile and respond to accept or decline the proposal.
    </p>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('interests.received') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            View Interest & Respond &rarr;
        </a>
    </div>
@endsection
