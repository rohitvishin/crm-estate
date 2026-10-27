<?php

namespace App\Services;

use App\Models\PaymentScheme;
use App\Support\PaymentPercentage;
use App\Support\SingleOrganization;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentSchemeManager
{
    public function __construct(private readonly SingleOrganization $organization) {}

    public function save(array $data, int $userId, ?int $schemeId = null): PaymentScheme
    {
        return DB::transaction(function () use ($data, $userId, $schemeId): PaymentScheme {
            $organizationId = $this->organization->id();
            $scheme = $schemeId
                ? PaymentScheme::query()->where('organization_id', $organizationId)
                    ->where('is_current', true)->lockForUpdate()->findOrFail($schemeId)
                : null;

            if ($scheme && (string) $scheme->project_id !== (string) ($data['project_id'] ?? null)) {
                throw ValidationException::withMessages(['project_id' => 'A payment scheme cannot be reassigned to another project.']);
            }

            $attributes = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ];
            $milestones = array_values($data['milestones']);

            if ($scheme && $scheme->bookings()->where('organization_id', $organizationId)->exists()) {
                $wasDefault = $scheme->is_default;
                $scheme->update([
                    'is_current' => false,
                    'is_default' => false,
                    'updated_by' => $userId,
                ]);
                $replacement = PaymentScheme::query()->create($attributes + [
                    'organization_id' => $organizationId,
                    'project_id' => $scheme->project_id,
                    'scheme_type' => $scheme->scheme_type,
                    'is_active' => $scheme->is_active,
                    'is_default' => $wasDefault,
                    'version' => $scheme->version + 1,
                    'is_current' => true,
                    'created_by' => $scheme->created_by,
                    'updated_by' => $userId,
                ]);
                $this->saveMilestones($replacement, $milestones, $organizationId);

                DB::table('projects')
                    ->where('organization_id', $organizationId)
                    ->where('default_payment_scheme_id', $scheme->id)
                    ->update(['default_payment_scheme_id' => $replacement->id]);

                return $replacement->load('milestones');
            }

            if ($scheme) {
                $scheme->update($attributes + ['updated_by' => $userId]);
                $scheme->milestones()->delete();
            } else {
                $scheme = PaymentScheme::query()->create($attributes + [
                    'organization_id' => $organizationId,
                    'project_id' => $data['project_id'] ?? null,
                    'scheme_type' => 'percentage',
                    'is_active' => true,
                    'is_default' => false,
                    'version' => 1,
                    'is_current' => true,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
            }

            $this->saveMilestones($scheme, $milestones, $organizationId);

            return $scheme->load('milestones');
        });
    }

    public function toggleDefault(PaymentScheme $scheme): bool
    {
        return DB::transaction(function () use ($scheme): bool {
            $organizationId = $this->organization->id();
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $scheme = PaymentScheme::query()->where('organization_id', $organizationId)
                ->where('is_current', true)->lockForUpdate()->findOrFail($scheme->id);

            if ($scheme->is_default) {
                $scheme->update(['is_default' => false]);
                $this->clearProjectDefault($scheme);

                return false;
            }

            if (! $scheme->is_active || ! $this->hasValidPercentageTotal($scheme)) {
                throw ValidationException::withMessages([
                    'scheme' => 'Only active schemes with milestones totaling exactly 100.0000% can be set as default.',
                ]);
            }

            PaymentScheme::query()->where('organization_id', $organizationId)
                ->where('is_current', true)
                ->where(function ($scope) use ($scheme): void {
                    if ($scheme->project_id === null) {
                        $scope->whereNull('project_id');
                    } else {
                        $scope->where('project_id', $scheme->project_id);
                    }
                })
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $scheme->update(['is_default' => true]);
            if ($scheme->project_id !== null) {
                DB::table('projects')->where('organization_id', $organizationId)
                    ->where('id', $scheme->project_id)
                    ->update(['default_payment_scheme_id' => $scheme->id]);
            }

            return true;
        });
    }

    public function setActive(PaymentScheme $scheme, bool $isActive): void
    {
        DB::transaction(function () use ($scheme, $isActive): void {
            $organizationId = $this->organization->id();
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $scheme = PaymentScheme::query()->where('organization_id', $organizationId)
                ->where('is_current', true)->lockForUpdate()->findOrFail($scheme->id);

            if ($isActive && ! $this->hasValidPercentageTotal($scheme)) {
                throw ValidationException::withMessages([
                    'scheme' => 'This scheme cannot be activated until its milestones total exactly 100.0000%.',
                ]);
            }

            $scheme->update([
                'is_active' => $isActive,
                'is_default' => $isActive && $scheme->is_default,
            ]);

            if (! $isActive) {
                $this->clearProjectDefault($scheme);
            }
        });
    }

    private function saveMilestones(PaymentScheme $scheme, array $milestones, int $organizationId): void
    {
        foreach ($milestones as $index => $milestone) {
            $scheme->milestones()->create([
                'organization_id' => $organizationId,
                'name' => trim($milestone['name']),
                'sequence_number' => $index + 1,
                'calculation_type' => 'percentage',
                'percentage' => $milestone['percentage'],
                'tax_rate' => 0,
            ]);
        }
    }

    private function hasValidPercentageTotal(PaymentScheme $scheme): bool
    {
        $milestones = $scheme->milestones()->get(['percentage']);
        if ($milestones->isEmpty()) {
            return false;
        }

        $total = PaymentPercentage::totalBasisPoints($milestones->pluck('percentage'));

        return $total === 1_000_000;
    }

    private function clearProjectDefault(PaymentScheme $scheme): void
    {
        DB::table('projects')->where('organization_id', $scheme->organization_id)
            ->where('default_payment_scheme_id', $scheme->id)
            ->update(['default_payment_scheme_id' => null]);
    }
}
