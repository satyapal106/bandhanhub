@extends('emails.layout')

@section('title', 'New Message Received - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        You have a new message! 💬
    </h2>
    <p>
        Hello {{ $recipient->name }},
    </p>
    <p>
        <strong>{{ $sender->name }}</strong> sent you a new message on BandhanHub Matrimony:
    </p>

    <div style="background-color: #F8FAFC; border-left: 4px solid #7A1315; padding: 18px; border-radius: 8px; margin: 25px 0;">
        <p style="margin: 0; font-size: 15px; color: #334155; font-style: italic;">
            "{{ \Illuminate\Support\Str::limit($chatMessage->body ?: ($chatMessage->attachment ? 'Sent an attachment' : 'Sent a message'), 160) }}"
        </p>
    </div>

    <p>
        Log in to your account to reply and continue the conversation.
    </p>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('chat.index') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            Reply to Message &rarr;
        </a>
    </div>
@endsection
