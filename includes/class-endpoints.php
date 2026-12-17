<?php
namespace WWR;

/**
 * Parses the endpoint list, one per line: "<events> | <url>"
 *   order.created | https://hook.eu1.make.com/abc
 *   order.status.completed,order.status.refunded | https://n8n.example.com/webhook/woo
 *   * | https://example.com/all
 */
final class Endpoints
{
    /** @return array<int,array{events:string[],url:string}> */
    public static function parse(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            [$events, $url] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
                continue;
            }
            $list = array_values(array_filter(array_map('trim', explode(',', strtolower($events)))));
            $out[] = ['events' => $list ?: ['*'], 'url' => $url];
        }
        return $out;
    }

    /** @return string[] urls subscribed to $event */
    public static function for_event(array $endpoints, string $event): array
    {
        $urls = [];
        foreach ($endpoints as $e) {
            foreach ($e['events'] as $pattern) {
                if ($pattern === '*' || $pattern === $event || (str_ends_with($pattern, '.*') && str_starts_with($event, substr($pattern, 0, -1)))) {
                    $urls[] = $e['url'];
                    break;
                }
            }
        }
        return array_values(array_unique($urls));
    }
}
