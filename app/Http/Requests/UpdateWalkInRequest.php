<?php

namespace App\Http\Requests;

class UpdateWalkInRequest extends WalkInRequest
{
    protected function creating(): bool
    {
        return false;
    }
}
