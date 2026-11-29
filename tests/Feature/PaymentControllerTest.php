<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Project;
use App\Models\Tower;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_accounts_can_view_filter_and_search_payment_history(): void
    {
        $user = $this->userWithPermissions(['payments.view']);
        $organizationId = (int) DB::table('organizations')->value('id');
        $firstPayment = $this->createPaymentRecord(
            $organizationId,
            'Aarav',
            '2026-09-10',
            'RCT-FIRST',
            'REF-FIRST',
            'GST',
        );
        $this->createPaymentRecord(
            $organizationId,
            'Diya',
            '2026-09-20',
            'RCT-SECOND',
            'REF-SECOND',
        );
        $otherOrganizationId = DB::table('organizations')->insertGetId([
            'name' => 'Other Organization',
            'slug' => 'other-organization',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createPaymentRecord(
            $otherOrganizationId,
            'Outside',
            '2026-09-20',
            'RCT-OUTSIDE',
            'REF-OUTSIDE',
        );

        $this->actingAs($user)->get(route('payments.index'))
            ->assertOk()
            ->assertSee('Payment History')
            ->assertSee(route('payments.index'), false)
            ->assertSee('formaction="'.route('payments.export').'"', false)
            ->assertSee('RCT-FIRST')
            ->assertSee('Aarav Owner')
            ->assertSee('GST')
            ->assertSee(route('bookings.show', $firstPayment['booking_id']), false)
            ->assertSee('RCT-SECOND')
            ->assertDontSee('RCT-OUTSIDE');

        $this->get(route('payments.index', ['owner_id' => $firstPayment['customer_id']]))
            ->assertOk()
            ->assertSee('RCT-FIRST')
            ->assertDontSee('RCT-SECOND');

        $this->get(route('payments.index', [
            'date_from' => '2026-09-11',
            'date_to' => '2026-09-20',
        ]))
            ->assertOk()
            ->assertSee('RCT-SECOND')
            ->assertDontSee('RCT-FIRST');

        $this->get(route('payments.index', ['search' => 'RCT-FIRST']))
            ->assertOk()
            ->assertSee('RCT-FIRST')
            ->assertDontSee('RCT-SECOND');

        $this->get(route('payments.index', ['search' => 'REF-SECOND']))
            ->assertOk()
            ->assertSee('RCT-SECOND')
            ->assertDontSee('RCT-FIRST');

        DB::table('payments')
            ->where('payment_number', 'PMT-Diya')
            ->update(['transaction_reference' => '=HYPERLINK("https://example.test","Click")']);

        $export = $this->get(route('payments.export', [
            'date_from' => '2026-09-11',
            'date_to' => '2026-09-20',
        ]));
        $export->assertDownload('payments.csv')->assertStreamed();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('RCT-SECOND', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('RCT-FIRST', $csv);
        $this->assertStringNotContainsString('RCT-OUTSIDE', $csv);
    }

    public function test_payment_history_requires_authentication_and_view_permission(): void
    {
        $this->get(route('payments.index'))->assertRedirect(route('login'));
        $this->get(route('payments.export'))->assertRedirect(route('login'));

        $userWithoutPermission = User::factory()->create(['status' => 'active']);

        $this->actingAs($userWithoutPermission)->get(route('payments.index'))->assertForbidden();
        $this->get(route('payments.export'))->assertForbidden();
    }

    public function test_payment_history_rejects_an_invalid_date_range(): void
    {
        $user = $this->userWithPermissions(['payments.view']);

        $this->actingAs($user)
            ->from(route('payments.index'))
            ->get(route('payments.index', [
                'date_from' => '2026-09-20',
                'date_to' => '2026-09-10',
            ]))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHasErrors('date_to');

        $this->from(route('payments.index'))
            ->get(route('payments.export', [
                'date_from' => '2026-09-20',
                'date_to' => '2026-09-10',
            ]))
            ->assertRedirect(route('payments.index'))
            ->assertSessionHasErrors('date_to');
    }

    /**
     * @return array{booking_id: int, customer_id: int}
     */
    private function createPaymentRecord(
        int $organizationId,
        string $ownerFirstName,
        string $paymentDate,
        string $receiptNumber,
        string $reference,
        string $paymentType = 'Principal',
    ): array {
        $project = Project::query()->create([
            'organization_id' => $organizationId,
            'name' => "{$ownerFirstName} Project",
            'code' => strtoupper($ownerFirstName),
            'status' => 'active',
        ]);
        $tower = Tower::query()->create([
            'organization_id' => $organizationId,
            'project_id' => $project->id,
            'name' => 'Tower A',
            'code' => 'A',
        ]);
        $unit = Unit::query()->create([
            'organization_id' => $organizationId,
            'project_id' => $project->id,
            'tower_id' => $tower->id,
            'unit_number' => 'A-101',
            'status' => 'booked',
        ]);
        $customer = Customer::query()->create([
            'organization_id' => $organizationId,
            'first_name' => $ownerFirstName,
            'last_name' => 'Owner',
            'phone' => '9876543210',
        ]);
        $booking = Booking::query()->create([
            'organization_id' => $organizationId,
            'project_id' => $project->id,
            'unit_id' => $unit->id,
            'customer_id' => $customer->id,
            'booking_number' => "BK-{$ownerFirstName}",
            'booking_date' => $paymentDate,
            'booking_status' => 'confirmed',
        ]);
        $now = now();
        $paymentId = DB::table('payments')->insertGetId([
            'organization_id' => $organizationId,
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'payment_number' => "PMT-{$ownerFirstName}",
            'payment_date' => $paymentDate,
            'amount' => '12500.00',
            'payment_mode' => 'NEFT',
            'payment_type' => $paymentType,
            'transaction_reference' => $reference,
            'bank_name' => 'Test Bank',
            'bank_branch' => 'Central Branch',
            'cheque_date' => null,
            'status' => 'confirmed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('receipts')->insert([
            'organization_id' => $organizationId,
            'payment_id' => $paymentId,
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
            'receipt_number' => $receiptNumber,
            'receipt_date' => $paymentDate,
            'amount' => '12500.00',
            'status' => 'issued',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'booking_id' => $booking->id,
            'customer_id' => $customer->id,
        ];
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWithPermissions(array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Payment history test role',
            'slug' => 'payment-history-'.Str::lower(Str::random(10)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permissions as $permission) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => DB::table('permissions')->where('slug', $permission)->value('id'),
            ]);
        }

        return User::factory()->create(['status' => 'active', 'role_id' => $roleId]);
    }
}
