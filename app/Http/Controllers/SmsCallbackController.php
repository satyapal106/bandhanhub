<?php

namespace App\Http\Controllers;

use App\Models\SmsLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SmsCallbackController extends Controller
{
    /**
     * Handle Real Time Delivery Report (DLR) Call Back from SMS Gateway.
     * GET /api/v1/sms/callback
     */
    public function handleCallback(Request $request): JsonResponse
    {
        Log::info('SMS Gateway DLR Callback Received:', $request->all());

        $txid           = $request->get('txid');
        $to             = $request->get('to');
        $from           = $request->get('from');
        $description    = $request->get('description');
        $pdu            = $request->get('pdu');
        $text           = $request->get('text');
        $deliveryStatus = $request->get('deliverystatus');
        $deliveryDt     = $request->get('deliverydt');

        if ($txid) {
            $smsLog = SmsLog::where('transaction_id', $txid)->first();
        } else {
            $smsLog = SmsLog::where('recipient', $to)
                ->where('status', 'SUBMIT_ACCEPTED')
                ->latest()
                ->first();
        }

        if ($smsLog) {
            $smsLog->update([
                'status'       => $deliveryStatus ?? 'DELIVERED',
                'description'  => $description ?? $smsLog->description,
                'pdu'          => $pdu ? (int)$pdu : $smsLog->pdu,
                'delivered_at' => $deliveryDt ? date('Y-m-d H:i:s', strtotime($deliveryDt)) : now(),
            ]);
        } else {
            // Log unmatched callback report
            SmsLog::create([
                'transaction_id' => $txid,
                'recipient'      => $to ?? 'UNKNOWN',
                'sender'         => $from,
                'message'        => $text ?? 'Callback entry',
                'status'         => $deliveryStatus ?? 'DELIVERED',
                'description'    => $description,
                'pdu'            => $pdu ? (int)$pdu : 1,
                'delivered_at'   => $deliveryDt ? date('Y-m-d H:i:s', strtotime($deliveryDt)) : now(),
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Delivery report processed successfully',
        ], 200);
    }
}
