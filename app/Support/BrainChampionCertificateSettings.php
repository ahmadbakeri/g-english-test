<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class BrainChampionCertificateSettings
{
    protected const STORAGE_RELATIVE_PATH = 'app/bc_certificate_settings.json';

    public static function defaults(): array
    {
        return [
            'published' => false,
            'published_at' => null,
            'sig1_name' => 'Pimpinan Genza Education Center',
            'sig1_title' => 'Kepala Cabang Tanjung PHM Noor',
            'sig2_name' => 'Ahmad Bakeri',
            'sig2_title' => 'Ketua Panitia Brain Champion 2027',
            'event_date' => 'Tanjung, 12 Januari 2027',
        ];
    }

    public static function get(): array
    {
        $path = storage_path(self::STORAGE_RELATIVE_PATH);
        $defaults = self::defaults();

        if (!File::exists($path)) {
            return $defaults;
        }

        try {
            $decoded = json_decode((string) File::get($path), true);
            if (!is_array($decoded)) {
                return $defaults;
            }

            return array_merge($defaults, $decoded);
        } catch (\Throwable) {
            return $defaults;
        }
    }

    public static function isPublished(): bool
    {
        return (bool) (self::get()['published'] ?? false);
    }

    public static function save(array $data): array
    {
        $current = self::get();
        $nextPublished = (bool) ($data['published'] ?? $current['published']);

        $merged = array_merge($current, [
            'published' => $nextPublished,
            'published_at' => $nextPublished
                ? ($current['published'] ? ($current['published_at'] ?? now('Asia/Makassar')->toIso8601String()) : now('Asia/Makassar')->toIso8601String())
                : null,
            'sig1_name' => trim((string) ($data['sig1_name'] ?? $current['sig1_name'])) ?: self::defaults()['sig1_name'],
            'sig1_title' => trim((string) ($data['sig1_title'] ?? $current['sig1_title'])) ?: self::defaults()['sig1_title'],
            'sig2_name' => trim((string) ($data['sig2_name'] ?? $current['sig2_name'])) ?: self::defaults()['sig2_name'],
            'sig2_title' => trim((string) ($data['sig2_title'] ?? $current['sig2_title'])) ?: self::defaults()['sig2_title'],
            'event_date' => trim((string) ($data['event_date'] ?? $current['event_date'])) ?: self::defaults()['event_date'],
        ]);

        $path = storage_path(self::STORAGE_RELATIVE_PATH);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $merged;
    }
}
