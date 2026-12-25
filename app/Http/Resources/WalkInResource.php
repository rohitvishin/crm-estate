<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalkInResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'serial_number' => $this->serial_number,
            'name' => $this->name,
            'visit_date' => $this->visit_date?->toDateString(),
            'enquired_at' => $this->enquired_at,
            'email' => $this->email,
            'phone' => $this->phone,
            'residential_contact' => $this->residential_contact,
            'office_contact' => $this->office_contact,
            'residential_address' => $this->residential_address,
            'pin_code' => $this->pin_code,
            'office_address' => $this->office_address,
            'location_preferred' => $this->location_preferred,
            'interested_in' => $this->interested_in,
            'budget_min' => $this->budget_min,
            'budget_max' => $this->budget_max,
            'reason_for_purchase' => $this->reason_for_purchase,
            'project' => $this->whenLoaded('project', fn (): ?array => $this->project ? [
                'id' => $this->project->id,
                'name' => $this->project->name,
            ] : null),
            'discovery_source' => $this->whenLoaded('discoverySource', fn (): ?array => $this->discoverySource ? [
                'id' => $this->discoverySource->id,
                'name' => $this->discoverySource->name,
            ] : null),
            'assigned_to' => $this->assigned_to,
            'assigned_salesperson' => $this->whenLoaded('assignedUser', fn (): ?array => $this->assignedUser ? [
                'id' => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ] : null),
            'sourcing_manager_id' => $this->sourcing_manager_id,
            'sourcing_manager' => $this->whenLoaded('sourcingManager', fn (): ?array => $this->sourcingManager ? [
                'id' => $this->sourcingManager->id,
                'name' => $this->sourcingManager->name,
            ] : null),
            'channel_partner' => [
                'id' => $this->channel_partner_id,
                'agent_name' => $this->channel_partner_agent_name,
                'firm_name' => $this->channel_partner_firm_name,
                'contact_number' => $this->channel_partner_contact_number,
                'email' => $this->channel_partner_email,
                'address' => $this->channel_partner_address,
                'broker_rera_number' => $this->channel_partner_rera_number,
            ],
            'status' => $this->status,
            'customer_id' => $this->customer_id,
            'converted_at' => $this->converted_at?->toISOString(),
            'created_by' => $this->created_by,
            'created_by_name' => $this->whenLoaded('creator', fn (): ?string => $this->creator?->name),
            'created_at' => $this->created_at?->toISOString(),
            'updated_by' => $this->updated_by,
            'updated_by_name' => $this->whenLoaded('updater', fn (): ?string => $this->updater?->name),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
