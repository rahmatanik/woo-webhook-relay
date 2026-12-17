<?php
namespace WWR;

/**
 * Signs the raw JSON body. Header format is GitHub-compatible: "sha256=<hex HMAC>".
 */
final class Signer
{
    public static function headers(string $body, string $secret, ?int $timestamp = null): array
    {
        $timestamp ??= time();
        return [
            'Content-Type' => 'application/json',
            'User-Agent' => 'WooWebhookRelay/1.0',
            'X-Relay-Timestamp' => (string) $timestamp,
            'X-Relay-Signature' => 'sha256=' . hash_hmac('sha256', $body, $secret),
        ];
    }

    public static function verify(string $body, string $header, string $secret): bool
    {
        return hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $header);
    }
}
