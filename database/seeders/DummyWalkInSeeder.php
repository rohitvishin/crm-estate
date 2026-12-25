<?php
namespace Database\Seeders;
use App\Models\WalkIn;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Test data only. Run: php artisan db:seed --class=DummyWalkInSeeder
 * Remove with: DELETE FROM leads WHERE email LIKE '%@dummy.test';
 */
class DummyWalkInSeeder extends Seeder
{
    public function run(int $count = 100): void
    {
        $organizationId = (int) DB::table('organizations')->value('id');
        $projectIds = DB::table('projects')->where('organization_id', $organizationId)->pluck('id')->all();
        $sourceIds = DB::table('lead_sources')->where('organization_id', $organizationId)->where('status', 'active')->pluck('id')->all();
        $userIds = DB::table('users')->where('status', 'active')->whereNotNull('role_id')->pluck('id')->all();
        $budgets = array_values(config('walk_ins.budget_ranges'));
        $first = ['Amit', 'Priya', 'Rahul', 'Sneha', 'Vikram', 'Neha', 'Rohan', 'Anjali', 'Karan', 'Pooja', 'Sanjay', 'Meera', 'Arjun', 'Kavita', 'Nikhil'];
        $last = ['Sharma', 'Patel', 'Mehta', 'Iyer', 'Singh', 'Desai', 'Joshi', 'Verma', 'Shah', 'Kulkarni', 'Nair', 'Gupta'];

        DB::transaction(function () use ($count, $organizationId, $projectIds, $sourceIds, $userIds, $budgets, $first, $last): void {
            for ($i = 1; $i <= $count; $i++) {
                $name = $first[array_rand($first)].' '.$last[array_rand($last)];
                $phone = (string) (9000000000 + $i);
                $budget = $budgets[array_rand($budgets)];
                $walkIn = WalkIn::query()->create([
                    'organization_id' => $organizationId,
                    'project_id' => $projectIds[array_rand($projectIds)],
                    'lead_source_id' => $sourceIds[array_rand($sourceIds)],
                    'assigned_to' => $userIds[array_rand($userIds)],
                    'created_by' => $userIds[0],
                    'updated_by' => $userIds[0],
                    'name' => $name,
                    'email' => 'dummy'.$i.'@dummy.test',
                    'phone' => $phone,
                    'normalized_phone' => $phone,
                    'budget_min' => $budget['min'],
                    'budget_max' => $budget['max'],
                    'status' => 'new',
                    'is_walk_in' => true,
                    'submission_token' => (string) Str::uuid(),
                    'visit_date' => now()->subDays(random_int(0, 60))->toDateString(),
                    'enquired_at' => collect(config('walk_ins.enquired_at'))->random(),
                    'residential_address' => 'Dummy address '.$i.', Mumbai',
                    'pin_code' => (string) random_int(400001, 400099),
                    'location_preferred' => 'N/A',
                    'interested_in' => collect(config('walk_ins.interested_in'))->random(),
                    'reason_for_purchase' => collect(config('walk_ins.reasons_for_purchase'))->random(),
                ]);
                $walkIn->forceFill(['serial_number' => 'WI-'.str_pad((string) $walkIn->id, 6, '0', STR_PAD_LEFT)])->save();
            }
        });
    }
}
