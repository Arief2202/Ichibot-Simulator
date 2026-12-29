<?php

namespace App\Exceptions;

use RuntimeException;

class MikrotikDeviceLimitException extends RuntimeException
{
    public function __construct(
        public readonly int $activeCount,
        public readonly int $maxDevices,
        string $message = ''
    ) {
        parent::__construct(
            $message !== ''
                ? $message
                : "Batas maksimal perangkat tercapai ({$activeCount}/{$maxDevices} perangkat aktif). Silakan logout dari perangkat lain terlebih dahulu atau hubungi admin."
        );
    }
}
