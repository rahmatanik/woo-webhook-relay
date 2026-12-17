<?php
namespace WWR;

final class Retry_Policy
{
    public function __construct(private int $maxAttempts = 6, private int $baseSeconds = 60, private int $capSeconds = 21600)
    {
    }

    /** Should a response with this HTTP status (0 = network error) be retried? */
    public function retryable(int $status): bool
    {
        return $status === 0 || $status === 408 || $status === 429 || $status >= 500;
    }

    /** Seconds to wait before attempt number $next (2-based), or null when giving up. */
    public function delay(int $next): ?int
    {
        if ($next > $this->maxAttempts) {
            return null;
        }
        return (int) min($this->capSeconds, $this->baseSeconds * (2 ** ($next - 2)));
    }
}
