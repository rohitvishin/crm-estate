<?php

namespace App\Http\Requests;

class StoreWalkInRequest extends WalkInRequest
{
    protected function creating(): bool
    {
        return true;
    }
}
