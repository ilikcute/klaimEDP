<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Claim;
use App\Models\ClaimDocument;
use App\Models\ClaimReceipt;
use App\Services\AuditService;
use App\Services\FraudDetectionService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    public function __construct(
        protected AuditService $auditService,
        protected FraudDetectionService $fraudDetectionService
    ) {}

    public function index(Request $request, Claim $claim): JsonResponse
    {
        if (!$claim->canBeViewedBy($request->user())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $claim->documents()->with(['receipt', 'uploader'])->get(),
        ]);
    }

    public function store(Request $request, Claim $claim): JsonResponse
    {
        $user = $request->user();

        if ($claim->current_state->isEditable()) {
            if (!$claim->canBeEditedBy($user)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }
        } elseif (!$user->hasRole(['ADMIN', 'FINANCE', 'EDP_ADM'])) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak dapat diunggah pada status klaim saat ini.',
            ], 422);
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,pdf,webp|max:10240', // max 10MB
            'document_type' => 'required|string',
            'claim_receipt_id' => 'nullable|integer',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy_meters' => 'nullable|numeric',
            'captured_at' => 'nullable|date',
            'location_address' => 'nullable|string|max:255',
            'original_checksum_sha256' => ['nullable', 'string', 'size:64', 'regex:/^[a-fA-F0-9]{64}$/'],
        ]);

        if (!empty($validated['claim_receipt_id'])) {
            $belongsToClaim = ClaimReceipt::where('id', $validated['claim_receipt_id'])
                ->where('claim_id', $claim->id)
                ->exists();
            if (!$belongsToClaim) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nota yang dipilih tidak berasal dari klaim ini.',
                ], 422);
            }
        }

        $file = $request->file('file');
        $sha256 = hash_file('sha256', $file->getRealPath());
        $detectedMime = $file->getMimeType() ?? 'application/octet-stream';
        if (!in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Tipe file tidak diizinkan.',
            ], 422);
        }

        $path = $file->store("claims/{$claim->id}", 'local');
        $docType = DocumentType::tryFrom($validated['document_type']) ?? DocumentType::SUPPORTING_DOC;
        $safeFilename = str_replace(['"', "\r", "\n", '/', '\\'], '_', basename($file->getClientOriginalName()));

        $originalSha256 = !empty($validated['original_checksum_sha256'])
            ? strtolower($validated['original_checksum_sha256'])
            : $sha256;

        $doc = $claim->documents()->create([
            'claim_receipt_id' => $validated['claim_receipt_id'] ?? null,
            'document_type' => $docType,
            'status' => DocumentStatus::RECEIVED,
            'original_filename' => $safeFilename,
            'storage_disk' => 'local',
            'storage_path' => $path,
            'mime_type' => $detectedMime,
            'file_size' => $file->getSize(),
            'checksum_sha256' => $sha256,
            'original_checksum_sha256' => $originalSha256,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'gps_accuracy_meters' => $validated['gps_accuracy_meters'] ?? null,
            'captured_at' => $validated['captured_at'] ?? now(),
            'location_address' => $validated['location_address'] ?? null,
            'uploaded_by' => $user->id,
            'received_at' => now(),
        ]);

        $duplicateMatches = $this->fraudDetectionService->findDuplicateDocumentMatches($sha256, $originalSha256, $claim->id);
        $fraudWarnings = [];
        if (!empty($duplicateMatches)) {
            $claimNumbers = collect($duplicateMatches)->pluck('claim_number')->unique()->values()->all();
            $fraudWarnings[] = [
                'code' => 'DUPLICATE_DOCUMENT_HASH',
                'severity' => 'HIGH',
                'message' => 'Foto kuitansi identik terdeteksi pada klaim lain: ' . implode(', ', $claimNumbers),
                'matched_claims' => $duplicateMatches,
            ];
            $this->auditService->log($user, 'DUPLICATE_DOCUMENT_DETECTED', ClaimDocument::class, $doc->id, null, [
                'claim_id' => $claim->id,
                'matched_claims' => $claimNumbers,
            ]);
        }

        $this->auditService->log($user, 'DOCUMENT_UPLOADED', ClaimDocument::class, $doc->id, null, [
            'filename' => $doc->original_filename,
            'size' => $doc->file_size,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil diunggah.',
            'data' => $doc->load('uploader'),
            'fraud_warnings' => $fraudWarnings,
        ], 201);
    }

    public function download(Request $request, ClaimDocument $document): StreamedResponse|JsonResponse
    {
        return $this->serveDocument($request, $document, 'attachment');
    }

    public function view(Request $request, ClaimDocument $document): StreamedResponse|JsonResponse
    {
        return $this->serveDocument($request, $document, 'inline');
    }

    protected function serveDocument(Request $request, ClaimDocument $document, string $disposition): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $claim = $document->claim;

        if (!$claim || !$claim->canBeViewedBy($user)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($document->storage_disk);

        if (!$disk->exists($document->storage_path)) {
            return response()->json(['success' => false, 'message' => 'File tidak ditemukan di storage.'], 404);
        }

        $safeFilename = str_replace(['"', "\r", "\n", '/', '\\'], '_', basename($document->original_filename));
        $safeMime = in_array($document->mime_type, self::ALLOWED_MIME_TYPES, true)
            ? $document->mime_type
            : 'application/octet-stream';

        $headers = [
            'Content-Type' => $safeMime,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($disposition === 'attachment') {
            return $disk->download($document->storage_path, $safeFilename, $headers);
        }

        $headers['Content-Disposition'] = 'inline; filename="' . $safeFilename . '"';

        return $disk->response($document->storage_path, $safeFilename, $headers);
    }

    public function destroy(Request $request, ClaimDocument $document): JsonResponse
    {
        $user = $request->user();
        $claim = $document->claim;

        if (!$claim->current_state->isEditable() && !$user->hasRole('ADMIN')) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak dapat dihapus pada status klaim saat ini.',
            ], 422);
        }

        if ($document->uploaded_by !== $user->id && $claim->requester_id !== $user->id && !$user->hasRole('ADMIN')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if (Storage::disk($document->storage_disk)->exists($document->storage_path)) {
            Storage::disk($document->storage_disk)->delete($document->storage_path);
        }

        $document->delete();
        $this->auditService->log($user, 'DOCUMENT_DELETED', ClaimDocument::class, $document->id, $document->toArray(), null);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil dihapus.',
        ]);
    }
}
