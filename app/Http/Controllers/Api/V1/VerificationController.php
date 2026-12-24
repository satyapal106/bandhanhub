<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\ProfileVerification;
use App\Models\User;
use App\Services\MediaSecurityService;
use App\Services\ProfileVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class VerificationController extends Controller
{
    /**
     * Get Current Verification Statuses
     * GET /api/v1/verification/status
     */
    public function status(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $verifications = ProfileVerification::where('user_id', $user->id)
            ->get(['id', 'verification_type', 'status', 'rejection_reason', 'reviewed_at', 'created_at', 'updated_at'])
            ->keyBy('verification_type');

        $availableTypes = [
            'mobile'         => 'Mobile Number Verification',
            'email'          => 'Email Address Verification',
            'govt_id'        => 'Government Issued Photo ID (Aadhaar / Passport / PAN / Voter ID)',
            'selfie'         => 'Live Selfie Photo Verification',
            'address_proof'  => 'Address Proof Document',
            'education'      => 'Education Degree / Certificate',
            'occupation'     => 'Employment / Income Proof',
        ];

        $summary = [];
        foreach ($availableTypes as $type => $label) {
            $record = $verifications->get($type);
            $isApproved = false;

            if ($type === 'mobile' && $user->phone_verified) {
                $isApproved = true;
            } elseif ($type === 'email' && $user->email_verified_at) {
                $isApproved = true;
            } elseif ($record && $record->status === 'approved') {
                $isApproved = true;
            }

            $summary[$type] = [
                'type'             => $type,
                'label'            => $label,
                'status'           => $isApproved ? 'approved' : ($record->status ?? 'not_submitted'),
                'is_verified'      => $isApproved,
                'rejection_reason' => $record?->rejection_reason,
                'submitted_at'     => $record?->created_at?->toIso8601String(),
                'reviewed_at'      => $record?->reviewed_at?->toIso8601String(),
            ];
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'is_verified_profile' => (bool) $user->is_verified_profile,
                'verification_status' => is_string($user->verification_status)
                    ? $user->verification_status
                    : ($user->verification_status?->value ?? 'pending'),
                'profile_verified_at' => $user->profile_verified_at?->toIso8601String(),
                'verifications'       => array_values($summary),
            ],
        ]);
    }

    /**
     * Submit Document for Verification
     * POST /api/v1/verification/submit
     */
    public function submit(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'verification_type' => 'required|string|in:govt_id,selfie,address_proof,education,occupation,income',
            'document'          => 'required|file|mimes:jpeg,jpg,png,pdf,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();
        $type = $request->verification_type;

        $existing = ProfileVerification::where('user_id', $user->id)
            ->where('verification_type', $type)
            ->first();

        if ($existing && $existing->status === 'approved') {
            return response()->json([
                'status'  => false,
                'message' => "Your {$type} verification has already been approved.",
            ], 400);
        }

        // Store file safely in private storage
        $file = $request->file('document');
        $extension = $file->getClientOriginalExtension();
        $fileName = "verification_{$user->id}_{$type}_" . time() . '.' . $extension;
        $path = $file->storeAs("verification_docs/user_{$user->id}", $fileName, 'private');

        $verification = ProfileVerification::updateOrCreate(
            ['user_id' => $user->id, 'verification_type' => $type],
            [
                'status'              => 'under_review',
                'document_path'       => [$path],
                'rejection_reason'    => null,
                'change_request_note' => null,
                'reviewed_by'         => null,
                'reviewed_at'         => null,
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Verification document submitted successfully and is currently under review.',
            'data'    => [
                'verification_id'   => $verification->id,
                'verification_type' => $verification->verification_type,
                'status'            => $verification->status,
                'submitted_at'      => $verification->updated_at->toIso8601String(),
            ],
        ], 201);
    }
}
