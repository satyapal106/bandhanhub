@extends('emails.layout')

@section('title', 'Your Interest Has Been Accepted! - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Interest Accepted! 🎉
    </h2>
    <p>
        Hello {{ $sender->name }},
    </p>
    <p>
        Wonderful news! <strong>{{ $accepter->name }}</strong> has accepted your Express Interest request on BandhanHub Matrimony.
    </p>

    <div style="background-color: #E8F5E9; border-left: 4px solid #2E7D32; padding: 20px; border-radius: 8px; margin: 25px 0; color: #1B5E20;">
        <h4 style="margin: 0 0 8px 0; font-size: 16px;">
            Connection Status: Connected!
        </h4>
        <p style="margin: 0;">
            You and {{ $accepter->name }} are now connected. You can start a conversation or view verified contact details.
        </p>
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('chat.index') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            Start Chatting Now &rarr;
        </a>
    </div>
@endsection
