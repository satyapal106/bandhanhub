@extends('emails.layout')

@section('title', 'Support Ticket Received - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Support Ticket Raised 🎫
    </h2>
    <p>
        Hello {{ $user->name }},
    </p>
    <p>
        We have received your support request. Our customer support team is reviewing your query and will update you shortly.
    </p>

    <div style="background-color: #FFF9F0; border: 1px solid #EAE0D5; padding: 20px; border-radius: 8px; margin: 25px 0;">
        <h4 style="margin: 0 0 10px 0; color: #7A1315;">
            Ticket Details:
        </h4>
        <p style="margin: 4px 0;"><strong>Ticket ID:</strong> #{{ $ticket->ticket_number }}</p>
        <p style="margin: 4px 0;"><strong>Subject:</strong> {{ $ticket->subject }}</p>
        <p style="margin: 4px 0;"><strong>Category:</strong> {{ ucfirst($ticket->category) }}</p>
        <p style="margin: 4px 0;"><strong>Priority:</strong> {{ ucfirst($ticket->priority) }}</p>
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('support.tickets.show', $ticket->id) }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            Track Ticket Status &rarr;
        </a>
    </div>
@endsection
