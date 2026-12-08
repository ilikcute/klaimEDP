<?php

namespace App\Http\Controllers;

use App\Enums\ClaimState;
use App\Enums\PaymentStatus;
use App\Models\Claim;
use App\Models\Payment;
use App\Services\AuditService;
use App\Services\WorkflowEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(
        protected WorkflowEngine $workflowEngine,
        protected AuditService $auditService
    ) {}

    public function show(Request $request, Claim $claim): JsonResponse
    {
        if (!$claim->canBeViewedBy($request->user())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $payment = $claim->payment()->with(['processor', 'proofDocument'])->first();

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    public function process(Request $request, Claim $claim): JsonResponse
    {
        $user = $request->user();

        if (!$user->hasRole(['FINANCE', 'ADMIN']) || !$user->hasPermission('claim.pay')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Hanya Finance atau Admin yang dapat memproses pembayaran.'], 403);
        }

        if ($claim->requester_id === $user->id && !$user->hasRole('ADMIN')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Pemohon tidak dapat memproses pembayaran klaim sendiri.'], 403);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'bank_name' => 'required|string|max:150',
            'account_number' => 'required|string|max:100',
            'account_name' => 'required|string|max:150',
            'payment_date' => 'required|date',
            'reference_number' => 'nullable|string|max:150',
            'notes' => 'nullable|string',
            'is_final' => 'boolean', // If true, transition to PAID, else PAYMENT_PROCESS
        ]);

        $idempotencyKey = $request->header('Idempotency-Key') ?? $request->idempotency_key;

        $payment = DB::transaction(function () use ($claim, $validated, $user, $idempotencyKey) {
            /** @var Claim $lockedClaim */
            $lockedClaim = Claim::where('id', $claim->id)->lockForUpdate()->firstOrFail();

            $isFinal = !empty($validated['is_final']);
            $status = $isFinal ? PaymentStatus::PAID : PaymentStatus::PROCESSING;

            // Check idempotency key before state transition guards so final payment retries replay safely
            if ($idempotencyKey) {
                $existing = Payment::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    $matches = $existing->claim_id === $lockedClaim->id
                        && (float)$existing->amount === (float)$validated['amount']
                        && $existing->bank_name === $validated['bank_name']
                        && $existing->bank_account_number === $validated['account_number']
                        && $existing->bank_account_name === $validated['account_name']
                        && $existing->status === $status;
                    if ($matches) {
                        return $existing;
                    }
                    abort(409, 'Idempotency key telah digunakan dengan data transaksi yang berbeda.');
                }
            }

            if (!in_array($lockedClaim->current_state, [ClaimState::APPROVED, ClaimState::PAYMENT_PROCESS])) {
                abort(422, 'Pembayaran hanya dapat dilakukan untuk klaim berstatus APPROVED atau PAYMENT_PROCESS.');
            }

            if ($validated['amount'] > $lockedClaim->total_amount) {
                abort(422, "Nominal pembayaran (Rp {$validated['amount']}) melebihi total klaim yang disetujui (Rp {$lockedClaim->total_amount}).");
            }

            $existingPayment = Payment::where('claim_id', $lockedClaim->id)->first();
            if ($existingPayment && $existingPayment->status === PaymentStatus::PAID) {
                abort(409, 'Klaim ini sudah lunas dibayar.');
            }

            $payment = Payment::updateOrCreate(
                ['claim_id' => $lockedClaim->id],
                [
                    'processed_by' => $user->id,
                    'amount' => $validated['amount'],
                    'payment_method' => 'BANK_TRANSFER',
                    'bank_name' => $validated['bank_name'],
                    'bank_account_number' => $validated['account_number'],
                    'bank_account_name' => $validated['account_name'],
                    'payment_date' => $validated['payment_date'],
                    'transfer_reference' => $validated['reference_number'] ?? null,
                    'status' => $status,
                    'idempotency_key' => $idempotencyKey,
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            // Transition claim state
            if ($isFinal) {
                $this->workflowEngine->transition(
                    $lockedClaim,
                    $lockedClaim->current_state === ClaimState::APPROVED ? 'PROCESS_PAYMENT' : 'COMPLETE_PAYMENT',
                    $user,
                    ['notes' => 'Pembayaran lunas: ' . ($validated['reference_number'] ?? '')]
                );

                $refreshed = $lockedClaim->fresh();
                if ($refreshed->current_state === ClaimState::PAYMENT_PROCESS) {
                    $this->workflowEngine->transition(
                        $refreshed,
                        'COMPLETE_PAYMENT',
                        $user,
                        ['notes' => 'Pembayaran selesai.']
                    );
                }
            } else {
                if ($lockedClaim->current_state === ClaimState::APPROVED) {
                    $this->workflowEngine->transition(
                        $lockedClaim,
                        'PROCESS_PAYMENT',
                        $user,
                        ['notes' => 'Pembayaran sedang diproses.']
                    );
                }
            }

            $auditData = $payment->toArray();
            $acct = (string)$payment->bank_account_number;
            $auditData['bank_account_number'] = strlen($acct) > 4
                ? str_repeat('*', strlen($acct) - 4) . substr($acct, -4)
                : '****';

            $this->auditService->log($user, 'PAYMENT_PROCESSED', Payment::class, $payment->id, null, $auditData);

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran berhasil diproses.',
            'data' => $payment->load(['processor', 'claim']),
        ]);
    }
}
