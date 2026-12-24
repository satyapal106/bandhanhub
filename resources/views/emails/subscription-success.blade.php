@extends('emails.layout')

@section('title', 'Membership Plan Activated! - BandhanHub')

@section('content')
    <h2 style="color: #7A1315; margin-top: 0; font-size: 22px; font-family: 'Georgia', serif;">
        Membership Activated! 👑
    </h2>
    <p>
        Hello {{ $user->name }},
    </p>
    <p>
        Thank you for subscribing to <strong>BandhanHub Premium</strong>. Your membership plan has been successfully activated!
    </p>

    <div style="background-color: #FFF9F0; border: 1px solid #EAE0D5; padding: 20px; border-radius: 10px; margin: 25px 0;">
        <h3 style="margin: 0 0 15px 0; color: #7A1315; border-bottom: 2px solid #D4AF37; padding-bottom: 8px;">
            Receipt & Membership Details
        </h3>
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #666;">Plan Name:</td>
                <td style="padding: 6px 0; font-weight: bold; color: #7A1315; text-align: right;">{{ $subscription->plan->name ?? 'Premium Plan' }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #666;">Amount Paid:</td>
                <td style="padding: 6px 0; font-weight: bold; color: #2E7D32; text-align: right;">₹{{ number_format($subscription->amount, 2) }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #666;">Activated On:</td>
                <td style="padding: 6px 0; font-weight: bold; text-align: right;">{{ \Carbon\Carbon::parse($subscription->starts_at)->format('d M Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #666;">Valid Until:</td>
                <td style="padding: 6px 0; font-weight: bold; color: #D4AF37; text-align: right;">{{ \Carbon\Carbon::parse($subscription->ends_at)->format('d M Y') }}</td>
            </tr>
            @if(!empty($subscription->gateway_payment_id))
            <tr>
                <td style="padding: 6px 0; color: #666;">Transaction ID:</td>
                <td style="padding: 6px 0; font-family: monospace; text-align: right;">{{ $subscription->gateway_payment_id }}</td>
            </tr>
            @endif
        </table>
    </div>

    <p style="font-weight: 600; color: #7A1315;">
        Features now unlocked for you:
    </p>
    <ul style="padding-left: 20px; color: #444;">
        <li>View verified contact numbers & email addresses directly</li>
        <li>Send unlimited Express Interest proposals</li>
        <li>Direct real-time messaging with accepted matches</li>
        <li>Priority profile highlight in search results</li>
    </ul>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ route('dashboard') }}" style="background: linear-gradient(135deg, #7A1315 0%, #A31D24 100%); color: #ffffff; text-decoration: none; padding: 14px 30px; border-radius: 25px; font-weight: bold; display: inline-block; font-size: 15px;">
            Start Exploring Premium Matches &rarr;
        </a>
    </div>
@endsection
