<?php

namespace App\Domains\Crewing\Http\Controllers;

use App\Domains\Crewing\Models\Seafarer;
use App\Domains\Crewing\Models\SeafarerCertificate;
use App\Domains\Crewing\Services\CertificateLifecycleService;
use App\Domains\Crewing\Services\CertificateStorageService;
use App\Domains\MasterData\Models\CertificateType;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeafarerCertificateController extends Controller
{
    public function __construct(
        private readonly CertificateStorageService $storage,
        private readonly CertificateLifecycleService $lifecycle,
    ) {}

    public function presignUpload(Request $request, Seafarer $seafarer): JsonResponse
    {
        $validated = $request->validate([
            'certificate_type_id' => ['required', 'integer', 'exists:certificate_types,id'],
            'file_name' => ['required', 'string', 'max:180'],
            'mime_type' => ['required', 'string', 'max:80'],
        ]);

        $certType = CertificateType::findOrFail($validated['certificate_type_id']);

        $presigned = $this->storage->createPresignedUploadUrl(
            $seafarer->id,
            $certType->code,
            $validated['file_name'],
            $validated['mime_type']
        );

        return response()->json(['data' => $presigned]);
    }

    public function store(Request $request, Seafarer $seafarer): JsonResponse
    {
        $validated = $request->validate([
            'certificate_type_id' => ['required', 'integer', 'exists:certificate_types,id'],
            'certificate_number' => ['required', 'string', 'max:80'],
            'issuing_country_iso2' => ['nullable', 'string', 'size:2', 'exists:countries,iso2'],
            'issuing_authority' => ['nullable', 'string', 'max:150'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'is_lifetime' => ['boolean'],
            's3_key' => ['nullable', 'string', 'max:255'],
            'file_name' => ['nullable', 'string', 'max:180'],
            'mime_type' => ['nullable', 'string', 'max:80'],
            'file_size' => ['nullable', 'integer', 'min:1'],
        ]);

        $certType = CertificateType::findOrFail($validated['certificate_type_id']);
        $isLifetime = (bool) ($validated['is_lifetime'] ?? false);
        $expiry = ! empty($validated['expiry_date']) && ! $isLifetime
            ? Carbon::parse($validated['expiry_date'])
            : null;

        $certificate = $seafarer->certificates()->create([
            'certificate_type_id' => $certType->id,
            'certificate_number' => $validated['certificate_number'],
            'issuing_country_iso2' => isset($validated['issuing_country_iso2'])
                ? strtoupper($validated['issuing_country_iso2'])
                : null,
            'issuing_authority' => $validated['issuing_authority'] ?? null,
            'issue_date' => $validated['issue_date'] ?? null,
            'expiry_date' => $expiry,
            'is_lifetime' => $isLifetime,
            's3_key' => $validated['s3_key'] ?? null,
            'file_name' => $validated['file_name'] ?? null,
            'mime_type' => $validated['mime_type'] ?? null,
            'file_size' => $validated['file_size'] ?? null,
            'version' => 1,
            'is_current' => true,
            'status' => $this->lifecycle->computeStatus($expiry, $isLifetime, $certType->alert_days_before),
        ])->load('certificateType:id,code,name,category,stcw_regulation,alert_days_before');

        return response()->json(['data' => $certificate], 201);
    }

    public function renew(Request $request, SeafarerCertificate $certificate): JsonResponse
    {
        $validated = $request->validate([
            'certificate_number' => ['required', 'string', 'max:80'],
            'issuing_country_iso2' => ['nullable', 'string', 'size:2', 'exists:countries,iso2'],
            'issuing_authority' => ['nullable', 'string', 'max:150'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'is_lifetime' => ['boolean'],
            's3_key' => ['nullable', 'string', 'max:255'],
            'file_name' => ['nullable', 'string', 'max:180'],
            'mime_type' => ['nullable', 'string', 'max:80'],
            'file_size' => ['nullable', 'integer', 'min:1'],
        ]);

        if (isset($validated['issuing_country_iso2'])) {
            $validated['issuing_country_iso2'] = strtoupper($validated['issuing_country_iso2']);
        }

        $renewed = $this->lifecycle->renewCertificate($certificate->load('certificateType'), $validated);

        return response()->json(['data' => $renewed], 201);
    }

    public function downloadUrl(SeafarerCertificate $certificate): JsonResponse
    {
        if (! $certificate->s3_key) {
            return response()->json(['message' => 'No document file attached to this certificate.'], 404);
        }

        return response()->json([
            'data' => [
                'download_url' => $this->storage->createPresignedDownloadUrl($certificate->s3_key),
                'file_name' => $certificate->file_name,
                'expires_in_seconds' => 600,
            ],
        ]);
    }

    public function expiring(Request $request): JsonResponse
    {
        $days = $request->integer('days', 90);
        $cutoff = now()->addDays($days)->toDateString();

        $certs = SeafarerCertificate::query()
            ->with([
                'seafarer:id,seafarer_code,first_name,last_name,status,rank_id',
                'seafarer.rank:id,code,name',
                'certificateType:id,code,name,category,stcw_regulation',
            ])
            ->where('is_current', true)
            ->where('is_lifetime', false)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $cutoff)
            ->orderBy('expiry_date')
            ->get();

        return response()->json([
            'data' => $certs,
            'summary' => [
                'total' => $certs->count(),
                'expired' => $certs->filter(fn ($c) => $c->days_remaining < 0)->count(),
                'red_30d' => $certs->filter(fn ($c) => $c->days_remaining >= 0 && $c->days_remaining <= 30)->count(),
                'amber_90d' => $certs->filter(fn ($c) => $c->days_remaining > 30 && $c->days_remaining <= 90)->count(),
            ],
        ]);
    }
}
