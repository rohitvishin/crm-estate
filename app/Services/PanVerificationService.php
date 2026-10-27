<?php

namespace App\Services;

use App\Contracts\PanVerificationProvider;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;

class PanVerificationService
{
    public function __construct(private readonly Container $container) {}

    /** @return array{status: string, message: string} */
    public function verify(string $pan): array
    {
        if (! $this->container->bound(PanVerificationProvider::class)) {
            return [
                'status' => 'unavailable',
                'message' => 'External PAN verification is not configured. The format is valid, but PAN is not verified.',
            ];
        }

        try {
            return $this->container->make(PanVerificationProvider::class)->verify($pan);
        } catch (BindingResolutionException) {
            return [
                'status' => 'unavailable',
                'message' => 'The configured PAN verification provider is unavailable.',
            ];
        }
    }
}