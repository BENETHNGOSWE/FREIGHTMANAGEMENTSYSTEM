<?php

namespace Tests\Feature;

use App\Exports\OfficeExpenseExport;
use App\Models\Client;
use App\Models\ClientType;
use App\Models\OfficeExpense;
use App\Models\officeExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The Office Expenses Report used to query the whole table, so one business saw
 * another business's expenses (and their total). These tests pin the tenant scope.
 */
class OfficeExpenseTenantTest extends TestCase
{
    use DatabaseTransactions;

    private Client $mine;
    private Client $theirs;
    private User $me;
    private OfficeExpense $myExpense;
    private OfficeExpense $theirExpense;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('office_expenses')) {
            $this->markTestSkipped('Run `php artisan migrate` before the expense tests.');
        }

        $type = ClientType::firstOrCreate(['name' => 'Freight']);

        $this->mine = Client::create([
            'client_name' => 'Expense Test Co', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'expense-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);
        $this->theirs = Client::create([
            'client_name' => 'Other Business Ltd', 'client_location' => 'Dar', 'client_city' => 'Dar',
            'client_country' => 'TZ', 'client_email' => 'other-' . uniqid() . '@example.test',
            'client_type_id' => $type->id,
        ]);

        $this->me = User::create([
            'name' => 'Expense Admin', 'email' => 'expense-admin-' . uniqid() . '@example.test',
            'password' => bcrypt('secret'), 'client_id' => $this->mine->id,
        ]);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->me->assignRole('admin');
        foreach (['list office_expenses', 'view office_expenses', 'update office_expenses'] as $ability) {
            Permission::firstOrCreate(['name' => $ability, 'guard_name' => 'web']);
            $this->me->givePermissionTo($ability);
        }
        $this->actingAs($this->me);

        $myCategory = officeExpenseCategory::create(['name' => 'Office', 'client_id' => $this->mine->id]);
        $theirCategory = officeExpenseCategory::create(['name' => 'Theirs', 'client_id' => $this->theirs->id]);

        $this->myExpense = OfficeExpense::create([
            'expenses_description' => 'My own white paper',
            'expenses_cost' => '12000',
            'status' => 1,
            'client_id' => $this->mine->id,
            'office_expense_categories_id' => $myCategory->id,
        ]);

        $this->theirExpense = OfficeExpense::create([
            'expenses_description' => 'Somebody elses diesel',
            'expenses_cost' => '999000',
            'status' => 0,
            'client_id' => $this->theirs->id,
            'office_expense_categories_id' => $theirCategory->id,
        ]);
    }

    public function test_the_report_lists_only_my_own_expenses(): void
    {
        $response = $this->get(route('admin.expense.report'))->assertOk();

        $response->assertSee('My own white paper');
        $response->assertDontSee('Somebody elses diesel', false);
    }

    public function test_the_total_is_my_total_only(): void
    {
        $response = $this->get(route('admin.expense.report'))->assertOk();

        // 12,000.00 — not 12,000.00 + 999,000.00
        $response->assertSee('12,000.00');
        $response->assertDontSee('1,011,000.00');
    }

    public function test_the_category_filter_only_offers_my_categories(): void
    {
        $this->get(route('admin.expense.report'))
            ->assertOk()
            ->assertSee('Office')
            ->assertDontSee('Theirs');
    }

    public function test_the_excel_export_carries_only_my_expenses(): void
    {
        $rows = (new OfficeExpenseExport(null, null, null, $this->mine->id))->collection();

        $descriptions = $rows->pluck('expenses_description');

        $this->assertTrue($descriptions->contains('My own white paper'));
        $this->assertFalse($descriptions->contains('Somebody elses diesel'));
    }

    public function test_i_cannot_open_another_business_expense_by_id(): void
    {
        $this->get(route('admin.show.officeexpense', $this->theirExpense->id))->assertNotFound();
        $this->get(route('admin.edit.officeexpense', $this->theirExpense->id))->assertNotFound();
        $this->get(route('admin.pdf.generate', $this->theirExpense->id))->assertNotFound();
        $this->get(route('admin.expense.pdf', $this->theirExpense->id))->assertNotFound();
    }

    public function test_i_can_still_open_my_own_expense(): void
    {
        $this->get(route('admin.edit.officeexpense', $this->myExpense->id))->assertOk();
    }
}
