@extends('emails.layout')

@section('title', 'Welcome to BandhanHub Matrimony!')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Welcome, {{ $user->name }}! 🎉
    </h2>
    <p>
        Thank you for joining <strong>BandhanHub Matrimony</strong>. Your profile has been registered successfully!
    </p>
    
    <div style="background-color: #FFF9F0; border-left: 4px solid #D4AF37; padding: 15px 20px; border-radius: 6px; margin: 25px 0;">
        <h4 style="margin: 0 0 10px 0; color: #7A1315; font-size: 15px;">Your Profile Credentials & Info:</h4>
        <p style="margin: 4px 0;"><strong>Name:</strong> {{ $user->name }}</p>
        <p style="margin: 4px 0;"><strong>Registered Mobile:</strong> +91 {{ $user->phone }}</p>
        <p style="margin: 4px 0;"><strong>Registered Email:</strong> {{ $user->email }}</p>
        @if(!empty($plainPassword))
            <p style="margin: 6px 0;"><strong>Your Generated Password:</strong> <span style="background-color: #7A1315; color: #ffffff; font-weight: bold; padding: 3px 10px; border-radius: 4px; font-family: monospace;">{{ $plainPassword }}</span></p>
        @endif
        @if(!empty($user->public_id))
            <p style="margin: 4px 0;"><strong>Matrimony Profile ID:</strong> <span style="color: #7A1315; font-weight: bold;">{{ $user->public_id }}</span></p>
        @endif
    </div>

    <p>
        You can now upload your best photos, search for compatible matches, express interest, and connect with potential soulmates across India and abroad.
    </p>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('dashboard') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px; box-shadow: 0 4px 10px rgba(122, 19, 21, 0.3);">
            Complete Your Profile & Find Matches &rarr;
        </a>
    </div>

    <p style="font-size: 13px; color: #666666; margin-top: 25px;">
        If you have any questions or need help setting up your preferences, our support team is always here for you.
    </p>
@endsection
