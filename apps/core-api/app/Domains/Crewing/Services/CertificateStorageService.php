<?php

namespace App\Domains\Crewing\Services;

use Aws\S3\S3Client;
use Illuminate\Support\Str;

class CertificateStorageService
{
    private ?S3Client $client = null;

    public function createPresignedUploadUrl(
        int $seafarerId,
        string $certCode,
        string $fileName,
        string $mimeType,
        int $expiresMinutes = 5
    ): array {
        $safeName = Str::slug(pathinfo($fileName, PATHINFO_FILENAME));
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION) ?: 'pdf');
        $key = sprintf(
            'seafarers/%d/certificates/%s/%s-%s.%s',
            $seafarerId,
            strtolower($certCode),
            now()->format('YmdHis'),
            $safeName ?: 'document',
            $ext
        );

        $command = $this->client()->getCommand('PutObject', [
            'Bucket' => $this->bucket(),
            'Key' => $key,
            'ContentType' => $mimeType,
        ]);

        $request = $this->client()->createPresignedRequest($command, "+{$expiresMinutes} minutes");

        return [
            'upload_url' => (string) $request->getUri(),
            's3_key' => $key,
            'bucket' => $this->bucket(),
            'expires_in_seconds' => $expiresMinutes * 60,
        ];
    }

    public function createPresignedDownloadUrl(string $s3Key, int $expiresMinutes = 10): string
    {
        $command = $this->client()->getCommand('GetObject', [
            'Bucket' => $this->bucket(),
            'Key' => $s3Key,
        ]);

        $request = $this->client()->createPresignedRequest($command, "+{$expiresMinutes} minutes");

        return (string) $request->getUri();
    }

    private function bucket(): string
    {
        return (string) (config('filesystems.disks.s3.bucket') ?: 'oceango-documents');
    }

    private function client(): S3Client
    {
        if ($this->client) {
            return $this->client;
        }

        $endpoint = config('filesystems.disks.s3.endpoint') ?: 'http://localhost:4566';

        $config = [
            'version' => 'latest',
            'region' => config('filesystems.disks.s3.region') ?: 'ap-southeast-1',
            'credentials' => [
                'key' => config('filesystems.disks.s3.key') ?: 'test',
                'secret' => config('filesystems.disks.s3.secret') ?: 'test',
            ],
            'use_path_style_endpoint' => (bool) (config('filesystems.disks.s3.use_path_style_endpoint') ?? true),
        ];

        if ($endpoint) {
            $config['endpoint'] = $endpoint;
        }

        return $this->client = new S3Client($config);
    }
}
