<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DevMailbox
{
    public static function isMailPreviewEnabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && in_array((string) config('mail.default'), ['log', 'array'], true);
    }

    public static function isGoogleDevSimulatorEnabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && empty(config('services.google.client_id'));
    }

    public static function isGoogleLoginAvailable(): bool
    {
        return (filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
            || self::isGoogleDevSimulatorEnabled();
    }

    public static function storagePath(): string
    {
        return storage_path('app/private/dev-mailbox.json');
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    public static function record(array $entry): void
    {
        $path = self::storagePath();
        File::ensureDirectoryExists(dirname($path));

        $messages = self::all();

        array_unshift($messages, array_merge([
            'id' => (string) Str::uuid(),
            'sent_at' => now()->toIso8601String(),
        ], $entry));

        $messages = array_slice($messages, 0, 30);

        File::put($path, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $path = self::storagePath();
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function clear(): void
    {
        $path = self::storagePath();
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public static function extractResetUrl(?string $html, ?string $text): ?string
    {
        foreach ([$text, $html] as $source) {
            if (! is_string($source) || $source === '') {
                continue;
            }
            if (preg_match('#https?://[^\s"\'<>]+/reset-password/[^\s"\'<>]+#i', $source, $matches)) {
                return html_entity_decode($matches[0], ENT_QUOTES, 'UTF-8');
            }
        }

        return null;
    }
}
