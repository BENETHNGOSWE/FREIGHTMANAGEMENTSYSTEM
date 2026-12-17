<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Roles decide what every other user may do, so the roles screen must not be a way in.
 *
 * Before this: /roles was behind `auth` only, and edit/update/delete took any role id —
 * including `owner`, `admin` and another business's role.
 */
class RoleAccessTest extends TestCase
{
    use DatabaseTransactions;

    private Client $mine;
    private Client $theirs;
    private User $admin;
    private User $staff;
    private User $owner;
    private Role $myRole;
    private Role $theirRole;
    private Role $shippedRole;
    private Role $ownerRole;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('roles') || ! Schema::hasColumn('roles', 'client_id')) {
            $this->markTestSkipped('Run `php artisan migrate --seed --seeder=PermissionsSeeder` first.');
        }

        $type = ClientType::firstOrCreate(['name' => 'Freight']);

        $this->mine = Client::create([
            'client_name' => 'Role Tenant A', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'role-a-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);
        $this->theirs = Client::create([
            'client_name' => 'Role Tenant B', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'role-b-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);

        Permission::firstOrCreate(['name' => 'view roles', 'guard_name' => 'web']);

        $this->admin = $this->user('role-admin', $this->mine->id);
        $this->admin->givePermissionTo('view roles');

        $this->staff = $this->user('role-staff', $this->mine->id);
        $this->staff->assignRole($this->globalRole('salesperson')->name);

        $this->owner = $this->user('role-owner', null);
        $this->ownerRole = $this->globalRole('owner');
        $this->owner->assignRole('owner');

        $this->shippedRole = $this->globalRole('manager');

        $this->myRole = Role::create([
            'name' => 'Desk ' . strtoupper(substr(uniqid(), -5)), 'guard_name' => 'web',
            'client_id' => $this->mine->id,
        ]);
        $this->theirRole = Role::create([
            'name' => 'Theirs ' . strtoupper(substr(uniqid(), -5)), 'guard_name' => 'web',
            'client_id' => $this->theirs->id,
        ]);
    }

    private function user(string $prefix, ?int $clientId): User
    {
        return User::create([
            'name' => $prefix, 'email' => $prefix . '-' . uniqid() . '@example.test',
            'password' => bcrypt('secret'), 'client_id' => $clientId,
        ]);
    }

    private function globalRole(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['client_id' => null]);
    }

    public function test_a_staff_member_cannot_open_the_roles_screen(): void
    {
        $this->actingAs($this->staff)->get(route('roles.index'))->assertForbidden();
    }

    public function test_a_client_admin_sees_only_its_own_roles_and_the_shipped_ones(): void
    {
        $this->actingAs($this->admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee(strtoupper($this->myRole->name))
            ->assertSee(strtoupper($this->shippedRole->name))
            ->assertDontSee(strtoupper($this->theirRole->name));
    }

    public function test_a_client_admin_can_edit_a_role_it_created(): void
    {
        $this->actingAs($this->admin)
            ->get(route('roles.edit', $this->myRole))
            ->assertOk()
            ->assertSee($this->myRole->name);
    }

    public function test_a_client_admin_cannot_edit_a_shipped_role(): void
    {
        $this->actingAs($this->admin)
            ->get(route('roles.edit', $this->shippedRole))
            ->assertNotFound();
    }

    public function test_a_client_admin_cannot_edit_or_update_another_clients_role(): void
    {
        $this->actingAs($this->admin)
            ->get(route('roles.edit', $this->theirRole))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->put(route('roles.update', $this->theirRole), ['name' => 'hijacked', 'permissions' => []])
            ->assertNotFound();

        $this->assertSame('Theirs', substr($this->theirRole->fresh()->name, 0, 6));
    }

    public function test_nobody_edits_the_owner_role(): void
    {
        $this->actingAs($this->owner)
            ->get(route('roles.edit', $this->ownerRole))
            ->assertForbidden();
    }

    public function test_a_role_still_held_by_staff_cannot_be_deleted(): void
    {
        $role = Role::create([
            'name' => 'Held ' . strtoupper(substr(uniqid(), -5)),
            'guard_name' => 'web', 'client_id' => $this->mine->id,
        ]);
        $this->staff->assignRole($role->name);

        $this->actingAs($this->admin)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect('roles')
            ->assertSessionHas('error');

        $this->assertNotNull($role->fresh());
    }

    public function test_an_unused_role_of_my_own_is_deleted(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('roles.destroy', $this->myRole))
            ->assertRedirect('roles');

        $this->assertNull($this->myRole->fresh());
    }
}
