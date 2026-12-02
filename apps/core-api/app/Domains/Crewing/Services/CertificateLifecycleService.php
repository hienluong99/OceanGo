<?php

namespace App\Domains\Crewing\Services;

use App\Domains\Crewing\Models\SeafarerCertificate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CertificateLifecycleService
{
    public function computeStatus(?Carbon $expiryDate, bool $isLifetime, int $alertDaysBefore = 90): string
    {
        if ($isLifetime || ! $expiryDate) {
            return 'valid';
        }

        $daysRemaining = (int) now()->startOfDay()->diffInDays($expiryDate->copy()->startOfDay(), false);

        if ($daysRemaining < 0) {
            return 'expired';
        }

        if ($daysRemaining <= $alertDaysBefore) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    public function renewCertificate(SeafarerCertificate $oldCert, array $newData): SeafarerCertificate
    {
        return DB::transaction(function () use ($oldCert, $newData) {
            $expiryDate = ! empty($newData['expiry_date']) ? Carbon::parse($newData['expiry_date']) : null;
            $isLifetime = (bool) ($newData['is_lifetime'] ?? false);
            $alertDays = $oldCert->certificateType?->alert_days_before ?? 90;

            $newCert = SeafarerCertificate::create([
                'seafarer_id' => $oldCert->seafarer_id,
                'certificate_type_id' => $oldCert->certificate_type_id,
                'certificate_number' => $newData['certificate_number'],
                'issuing_country_iso2' => $newData['issuing_country_iso2'] ?? $oldCert->issuing_country_iso2,
                'issuing_authority' => $newData['issuing_authority'] ?? $oldCert->issuing_authority,
                'issue_date' => $newData['issue_date'] ?? null,
                'expiry_date' => $isLifetime ? null : $expiryDate,
                'is_lifetime' => $isLifetime,
                's3_key' => $newData['s3_key'] ?? null,
                'file_name' => $newData['file_name'] ?? null,
                'mime_type' => $newData['mime_type'] ?? null,
                'file_size' => $newData['file_size'] ?? null,
                'version' => $oldCert->version + 1,
                'is_current' => true,
                'status' => $this->computeStatus($expiryDate, $isLifetime, $alertDays),
            ]);

            $oldCert->update([
                'is_current' => false,
                'replaced_by_id' => $newCert->id,
            ]);

            return $newCert->load('certificateType');
        });
    }

    /**
     * Scan current certificates and synchronize expiry statuses.
     *
     * @return array<string, int>
     */
    public function refreshExpiryStatuses(): array
    {
        $summary = [
            'checked' => 0,
            'expired' => 0,
            'critical_7d' => 0,
            'warning_30d' => 0,
            'notice_90d' => 0,
            'valid' => 0,
        ];

        $certs = SeafarerCertificate::with('certificateType')
            ->where('is_current', true)
            ->get();

        foreach ($certs as $cert) {
            $summary['checked']++;
            $alertDays = $cert->certificateType?->alert_days_before ?? 90;
            $newStatus = $this->computeStatus($cert->expiry_date, $cert->is_lifetime, $alertDays);

            if ($cert->status !== $newStatus) {
                $cert->update(['status' => $newStatus]);
            }

            $days = $cert->days_remaining;
            if ($days === null || $days > 90) {
                $summary['valid']++;
            } elseif ($days < 0) {
                $summary['expired']++;
            } elseif ($days <= 7) {
                $summary['critical_7d']++;
            } elseif ($days <= 30) {
                $summary['warning_30d']++;
            } else {
                $summary['notice_90d']++;
            }
        }

        return $summary;
    }
}
