<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientType;
use App\Models\Container;
use App\Models\Containerloading;
use App\Models\Customer;
use App\Models\Loadpackage;
use App\Models\Loadpackagetype;
use App\Models\UnitType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Two leaks found in the client-side audit:
 *  - the "add cargo to container" modal listed every business's cargo,
 *  - load tracking answered for another business's load number.
 */
class ContainerAndTrackingTenantTest extends TestCase
{
    use DatabaseTransactions;

    private Client $mine;
    private Client $theirs;
    private User $me;
    private Container $myContainer;
    private Container $theirContainer;
    private Loadpackage $myLoad;
    private Loadpackage $theirLoad;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('containerloadings')) {
            $this->markTestSkipped('Run `php artisan migrate` first.');
        }

        $type = ClientType::firstOrCreate(['name' => 'Freight']);

        $this->mine = Client::create([
            'client_name' => 'Tenant A', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'a-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);
        $this->theirs = Client::create([
            'client_name' => 'Tenant B', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'b-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);

        $this->me = User::create([
            'name' => 'Tenant A Admin', 'email' => 'a-admin-' . uniqid() . '@example.test',
            'password' => bcrypt('secret'), 'client_id' => $this->mine->id,
        ]);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->me->assignRole('admin');
        $this->actingAs($this->me);

        $this->myContainer = Container::create([
            'client_id' => $this->mine->id, 'container_number' => 'MINE1234567',
            'container_size' => '20ft', 'container_volume' => 33, 'container_status' => 'Open',
        ]);
        $this->theirContainer = Container::create([
            'client_id' => $this->theirs->id, 'container_number' => 'THEIRS7654321',
            'container_size' => '40ft', 'container_volume' => 67, 'container_status' => 'Open',
        ]);

        $this->myLoad = $this->makeLoad($this->mine, 'MY-LOAD-001');
        $this->theirLoad = $this->makeLoad($this->theirs, 'THEIR-LOAD-999');
    }

    private function makeLoad(Client $client, string $loadNo): Loadpackage
    {
        $customer = Customer::create([
            'customer_firstname' => 'Customer of ' . $client->client_name,
            'phone' => '0712000' . random_int(100, 999),
            'user_id' => $this->me->id,
            'client_id' => $client->id,
        ]);

        $unit = UnitType::firstOrCreate(['unittype_name' => 'KG'], ['unitytype_initial' => 'kg', 'client_id' => $client->id]);
        $packageType = Loadpackagetype::firstOrCreate(
            ['load_type_name' => 'Carton', 'client_id' => $client->id],
            ['load_type_description' => 'Carton']
        );

        return Loadpackage::create([
            'load_no' => $loadNo,
            'load_name' => 'Shoes',
            'load_price' => 0,
            'load_weight_value' => 2,
            'load_description' => 'Test cargo',
            'load_transport_date' => now()->toDateString(),
            'load_delivery_date' => now()->addDays(20)->toDateString(),
            'load_trucking_number' => 'TRK-1',
            'client_id' => $client->id,
            'customer_id' => $customer->id,
            'unittype_id' => $unit->id,
            'loadpackagetype_id' => $packageType->id,
            'user_id' => $this->me->id,
            'cargo_status' => 'Arrived',
        ]);
    }

    public function test_the_add_cargo_modal_lists_only_my_own_cargo(): void
    {
        $this->get(route('admin.load.container', $this->myContainer->id))
            ->assertOk()
            ->assertSee($this->myLoad->load_no)
            ->assertDontSee($this->theirLoad->load_no);
    }

    public function test_i_cannot_open_the_modal_of_another_business_container(): void
    {
        $this->get(route('admin.load.container', $this->theirContainer->id))->assertNotFound();
    }

    public function test_attaching_ignores_a_cargo_id_from_another_business(): void
    {
        $this->postJson(route('admin.attachload.container', $this->myContainer->id), [
            'package_ids' => [$this->theirLoad->id],
        ])->assertOk();

        $this->assertSame(
            0,
            Containerloading::where('container_id', $this->myContainer->id)
                ->where('loadpackage_id', $this->theirLoad->id)->count()
        );
    }

    public function test_i_cannot_attach_to_another_business_container(): void
    {
        $this->postJson(route('admin.attachload.container', $this->theirContainer->id), [
            'package_ids' => [$this->myLoad->id],
        ])->assertNotFound();

        $this->assertSame(0, Containerloading::where('container_id', $this->theirContainer->id)->count());
    }

    public function test_tracking_finds_my_own_load(): void
    {
        $this->post(route('admin.loadtracking.loadpackage'), ['load_no' => $this->myLoad->load_no])
            ->assertOk()
            ->assertViewIs('dashboards.admin.loadpackages.track')
            ->assertSee('Customer of Tenant A');
    }

    public function test_tracking_does_not_answer_for_another_business_load(): void
    {
        $this->from(route('admin.loadtrackingpage.loadpackage'))
            ->post(route('admin.loadtracking.loadpackage'), ['load_no' => $this->theirLoad->load_no])
            ->assertRedirect(route('admin.loadtrackingpage.loadpackage'))
            ->assertSessionHas('error');
    }
}
