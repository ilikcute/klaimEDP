<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Services\WorkflowEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function __construct(protected WorkflowEngine $workflowEngine) {}

    public function submit(Request $request, Claim $claim): JsonResponse
    {
        $request->validate(['notes' => 'nullable|string|max:1000']);
        $action = $claim->current_state->value === 'NEED_REVISION' ? 'RESUBMIT' : 'SUBMIT';

        return $this->runTransition($request, $claim, $action, 'Klaim berhasil diajukan.');
    }

    public function review(Request $request, Claim $claim): JsonResponse
    {
        return $this->handleDecision($request, $claim, 'START_REVIEW,FORWARD,REQUEST_REVISION,REJECT', 'Review EDP Adm berhasil diproses.');
    }

    public function supervisorVerification(Request $request, Claim $claim): JsonResponse
    {
        return $this->handleDecision($request, $claim, 'VERIFY,REQUEST_REVISION,REJECT', 'Verifikasi Supervisor berhasil diproses.');
    }

    public function managerVerification(Request $request, Claim $claim): JsonResponse
    {
        return $this->handleDecision($request, $claim, 'VERIFY,REQUEST_REVISION,REJECT', 'Verifikasi Manager berhasil diproses.');
    }

    public function financeVerification(Request $request, Claim $claim): JsonResponse
    {
        return $this->handleDecision($request, $claim, 'VERIFY,REQUEST_REVISION,REJECT', 'Verifikasi Finance berhasil diproses.');
    }

    public function managementApproval(Request $request, Claim $claim): JsonResponse
    {
        return $this->handleDecision($request, $claim, 'APPROVE,REQUEST_REVISION,REJECT', 'Keputusan Management Approval berhasil diproses.');
    }

    public function requestRevision(Request $request, Claim $claim): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        return $this->runTransition($request, $claim, 'REQUEST_REVISION', 'Permintaan revisi berhasil dikirim ke pembuat klaim.');
    }

    public function reject(Request $request, Claim $claim): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        return $this->runTransition($request, $claim, 'REJECT', 'Klaim telah ditolak.');
    }

    public function cancel(Request $request, Claim $claim): JsonResponse
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        return $this->runTransition($request, $claim, 'CANCEL', 'Klaim telah dibatalkan.');
    }

    protected function handleDecision(Request $request, Claim $claim, string $allowed, string $message): JsonResponse
    {
        $request->validate([
            'decision' => "required|in:{$allowed}",
            'notes' => 'nullable|string|max:1000',
            'reason' => 'nullable|string|max:500',
        ]);

        return $this->runTransition($request, $claim, $request->decision, $message);
    }

    protected function runTransition(Request $request, Claim $claim, string $action, string $message): JsonResponse
    {
        $updated = $this->workflowEngine->transition(
            $claim,
            $action,
            $request->user(),
            $request->only(['notes', 'reason', 'reason_code'])
        );

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $updated,
        ]);
    }
}
