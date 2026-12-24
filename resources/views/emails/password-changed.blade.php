@extends('emails.layout')

@section('title', 'Security Alert: Password Changed - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Password Changed Successfully 🛡️
    </h2>
    <p>
        Hello {{ $user->name }},
    </p>
    <p>
        This email confirms that your BandhanHub account password was successfully updated on <strong>{{ now()->format('d M Y, h:i A') }}</strong>.
    </p>

    <div style="background-color: #E8F5E9; border-left: 4px solid #2E7D32; padding: 15px 20px; border-radius: 6px; margin: 25px 0; color: #1B5E20;">
        <strong>Status:</strong> Your new password is now active. You can log into your account using your updated password.
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('login') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            Log In Now &rarr;
        </a>
    </div>

    <p style="font-size: 13px; color: #D32F2F; margin-top: 25px; font-weight: 500;">
        ⚠️ If you did NOT change your password, please contact BandhanHub Support immediately at <a href="mailto:info@bandhanhub.in" style="color: #D32F2F; text-decoration: underline;">info@bandhanhub.in</a> to secure your account.
    </p>
@endsection
