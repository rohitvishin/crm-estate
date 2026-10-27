<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Resolves the one configured organization used by the legacy CRM foreign keys. */
class SingleOrganization
{
    public function id(): int
    {
        $configuredId = config('app.organization_id');
        if ($configuredId) {
            return (int) $configuredId;
        }

        $id = DB::table('organizations')->where('status', 'active')->orderBy('id')->value('id')
            ?? DB::table('organizations')->orderBy('id')->value('id');

        if (! $id) {
            throw new RuntimeException('Create the single organization record before using the CRM.');
        }

        return (int) $id;
    }
}