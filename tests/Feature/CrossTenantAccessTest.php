<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\Companyinvoicedetail;
use App\Models\Container;
use App\Models\Customer;
use App\Models\Customercategory;
use App\Models\Customerlead;
use App\Models\GodownAddress;
use App\Models\Loadpackage;
use App\Models\Loadpackagetype;
use App\Models\Payment;
use App\Models\Staff;
use App\Models\StaffType;
use App\Models\UnitType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * P1 #3 of docs/CLIENT_SIDE_AUDIT.md.
 *
 * Every one of these screens took the record straight from the URL, so a client could open
 * — and with update, overwrite — another business's row by guessing its id. One record of
 * each kind is created for a second business and requested by the first one: 404 expected.
 */
class CrossTenantAccessTest extends TestCase
{
    use DatabaseTransactions;

    private Client $mine;
    private Client $theirs;
    private User $me;

    /** model instance created for the *other* client, per resource key */
    private array $foreign = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('godown_addresses')) {
            $this->markTestSkipped('Run `php artisan migrate` first.');
        }

        $type = ClientType::firstOrCreate(['name' => 'Freight']);

        $this->mine = Client::create([
            'client_name' => 'Tenant A', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'cta-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);
        $this->theirs = Client::create([
            'client_name' => 'Tenant B', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'ctb-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);

        $this->me = User::create([
            'name' => 'Tenant A Admin', 'email' => 'ct-admin-' . uniqid() . '@example.test',
            'password' => bcrypt('secret'), 'client_id' => $this->mine->id,
        ]);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->me->assignRole('admin');
        $this->actingAs($this->me);

        $this->buildForeignRecords();
    }

    private function buildForeignRecords(): void
    {
        $b = $this->theirs;

        $this->foreign['customer'] = Customer::create([
            'customer_firstname' => 'Their Customer', 'phone' => '0713000111',
            'user_id' => $this->me->id, 'client_id' => $b->id,
        ]);

        $unit = UnitType::create([
            'client_id' => $b->id, 'unittype_name' => 'KG', 'unitytype_initial' => 'kg',
        ]);
        $packageType = Loadpackagetype::create([
            'load_type_name' => 'Carton', 'client_id' => $b->id,
        ]);

        $this->foreign['loadpackage'] = Loadpackage::create([
            'load_no' => 'THEIR-TENANT-' . uniqid(),
            'load_name' => 'Shoes', 'load_price' => 0, 'load_weight_value' => 2,
            'load_description' => 'other business cargo',
            'load_transport_date' => now()->toDateString(),
            'load_delivery_date' => now()->addDays(20)->toDateString(),
            'load_trucking_number' => 'TRK-9',
            'client_id' => $b->id,
            'customer_id' => $this->foreign['customer']->id,
            'unittype_id' => $unit->id,
            'loadpackagetype_id' => $packageType->id,
            'user_id' => $this->me->id,
            'cargo_status' => 'Arrived',
        ]);

        $this->foreign['container'] = Container::create([
            'client_id' => $b->id, 'container_number' => 'THEIR' . random_int(1000000, 9999999),
            'container_size' => '40ft', 'container_volume' => 67, 'container_status' => 'Open',
        ]);

        $this->foreign['payment'] = Payment::create([
            'client_id' => $b->id, 'Bank_name' => 'Their Bank',
            'account_name' => 'Tenant B', 'account_number' => '000111222',
        ]);

        $branch = Branch::create([
            'client_id' => $b->id, 'branch_name' => 'Their Branch', 'branch_code' => 'TBB',
        ]);
        $this->foreign['branch'] = $branch;

        $staffType = StaffType::firstOrCreate(
            ['staff_type_name' => 'Driver'],
            ['staff_type_description' => 'Driver']
        );

        $this->foreign['staff'] = Staff::create([
            'staff_firstname' => 'Their', 'staff_lastname' => 'Staff',
            'staff_email' => 'their-staff-' . uniqid() . '@example.test',
            'phone' => '0713000222', 'staff_gender' => 'male',
            'client_id' => $b->id, 'staff_type_id' => $staffType->id,
            'user_id' => $this->me->id, 'branch_id' => $branch->id,
        ]);

        $this->foreign['unittype'] = $unit;
        $this->foreign['loadpackagetype'] = $packageType;

        $this->foreign['customercategory'] = Customercategory::create([
            'categoryname' => 'Their Category', 'client_id' => $b->id,
        ]);

        $this->foreign['godownaddress'] = GodownAddress::create([
            'godown_location' => 'Their Godown', 'client_id' => $b->id,
        ]);

        $this->foreign['companyinvoicedetail'] = Companyinvoicedetail::create([
            'office_phone' => '0713000333', 'client_id' => $b->id,
        ]);

        $this->foreign['customerlead'] = Customerlead::create([
            'customer_firstname' => 'Their Lead', 'user_id' => $this->me->id,
            'client_id' => $b->id, 'category_id' => $this->foreign['customercategory']->id,
        ]);
    }

    /** @return array<string, array{0:string, 1:string}> [resource key => [show route, edit route]] */
    private function screens(): array
    {
        return [
            'customer' => ['admin.show.customer', 'admin.edit.customer'],
            'loadpackage' => ['admin.show.loadpackage', 'admin.edit.loadpackage'],
            'container' => ['admin.show.container', 'admin.edit.container'],
            'payment' => ['admin.show.payment', 'admin.edit.payment'],
            'staff' => ['admin.show.staff', 'admin.edit.staff'],
            'branch' => ['admin.show.branch', 'admin.edit.branch'],
            'unittype' => ['admin.show.unittype', 'admin.edit.unittype'],
            'customercategory' => ['admin.show.customercategory', 'admin.edit.customercategory'],
            'loadpackagetype' => ['admin.show.loadpackagetpye', 'admin.edit.loadpackagetpye'],
            'godownaddress' => ['admin.show.godownaddress', 'admin.edit.godownaddress'],
            'companyinvoicedetail' => ['admin.show.companyinvoicedetail', 'admin.edit.companyinvoicedetail'],
            'customerlead' => ['admin.show.customerlead', 'admin.edit.customerlead'],
        ];
    }

    public function test_every_screen_refuses_another_business_record(): void
    {
        foreach ($this->screens() as $key => [$showRoute, $editRoute]) {
            $id = $this->foreign[$key]->id;

            $this->get(route($showRoute, $id))
                ->assertNotFound("{$showRoute} showed a {$key} of another client");

            $this->get(route($editRoute, $id))
                ->assertNotFound("{$editRoute} opened a {$key} of another client");
        }
    }

    public function test_my_own_records_are_not_blocked_by_the_guard(): void
    {
        $mine = Customer::create([
            'customer_firstname' => 'My Customer', 'phone' => '0713000444',
            'user_id' => $this->me->id, 'client_id' => $this->mine->id,
        ]);

        // 200 when the policy allows it, 403 when this user lacks the permission — the
        // point is that a record of MY client never comes back as 404 from the tenant guard
        $status = $this->get(route('admin.show.customer', $mine->id))->getStatusCode();
        $this->assertContains($status, [200, 403]);
    }
}
