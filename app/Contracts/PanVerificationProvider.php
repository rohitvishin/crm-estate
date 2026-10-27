<?php

namespace App\Contracts;

interface PanVerificationProvider
{
    /** @return array{status: string, message: string} */
    public function verify(string $pan): array;
}