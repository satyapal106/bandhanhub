@extends('emails.layout')

@section('title', 'Reset Your Password - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Reset Your Password 🔑
    </h2>
    <p>
        Hello {{ $user->name }},
    </p>
    <p>
        We received a request to reset the password for your BandhanHub account associated with <strong>{{ $user->email }}</strong>.
    </p>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ url(route('password.reset', ['token' => $token, 'email' => $user->email], false)) }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px; box-shadow: 0 4px 10px rgba(122, 19, 21, 0.3);">
            Reset Password
        </a>
    </div>

    <div style="background-color: #F8F9FA; border: 1px dashed #CCCCCC; padding: 15px; border-radius: 6px; font-size: 13px; color: #555555; word-break: break-all;">
        If button above doesn't work, copy and paste this link into your browser:<br>
        <a href="{{ url(route('password.reset', ['token' => $token, 'email' => $user->email], false)) }}" style="color: #7A1315;">
            {{ url(route('password.reset', ['token' => $token, 'email' => $user->email], false)) }}
        </a>
    </div>

    <p style="font-size: 13px; color: #777777; margin-top: 25px;">
        This password reset link is valid for {{ config('auth.passwords.users.expire', 60) }} minutes. If you did not request a password reset, please ignore this email or contact support if you suspect unauthorized activity.
    </p>
@endsection
