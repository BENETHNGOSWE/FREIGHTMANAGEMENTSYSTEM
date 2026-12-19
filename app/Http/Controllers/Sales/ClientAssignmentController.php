<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRankingHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Assigning clients to salespeople. The sales manager gets the whole client list of
 * his company, ticks as many as he likes (one client or fifty), picks a salesperson
 * and saves. Every row is checked against the tenant before it is written.
 */
class ClientAssignmentController extends Controller
{
    protected $data = [];

    public function __construct()
    {
        $this->middleware('SalesManager');
    }

    public function index(Request $request)
    {
        $clientId = auth()->user()->client_id;

        $salespersonId = $request->query('salesperson');
        $search = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->where('client_id', $clientId)
            ->when($salespersonId === 'none', fn ($query) => $query->whereNull('salesperson_id'))
            ->when($salespersonId !== null && $salespersonId !== '' && $salespersonId !== 'none',
                fn ($query) => $query->where('salesperson_id', $salespersonId))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . strtolower($search) . '%';
                $query->where(function ($inner) use ($like) {
                    $inner->whereRaw('LOWER(customer_firstname) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_lastname) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_no) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(phone) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_email) LIKE ?', [$like]);
                });
            })
            ->with('salesperson')
            ->orderBy('customer_firstname')
            ->paginate(50)
            ->withQueryString();

        $this->data['customers'] = $customers;
        $this->data['salespeople'] = $this->salespeople($clientId);
        $this->data['selectedSalesperson'] = $salespersonId;
        $this->data['search'] = $search;
        $this->data['rankings'] = Customer::RANKINGS;
        $this->data['colours'] = Customer::RANKING_COLOURS;
        $this->data['unassignedCount'] = Customer::where('client_id', $clientId)
            ->whereNull('salesperson_id')
            ->count();

        return view('dashboards.sales.assignment.index', $this->data);
    }

    public function store(Request $request)
    {
        $clientId = auth()->user()->client_id;

        $validated = $request->validate([
            'customer_ids'    => 'required|array|min:1',
            'customer_ids.*'  => 'integer',
            'salesperson_id'  => 'required|integer',
            'ranking'         => 'nullable|in:' . implode(',', array_keys(Customer::RANKINGS)),
        ], [
            'customer_ids.required' => 'Select at least one client first.',
            'salesperson_id.required' => 'Choose the salesperson who will own these clients.',
        ]);

        // The salesperson must be one of ours: another company's id is simply not found.
        $salesperson = $this->salespeople($clientId)
            ->firstWhere('id', (int) $validated['salesperson_id']);

        abort_unless($salesperson, 404);

        $ids = Customer::where('client_id', $clientId)
            ->whereIn('id', $validated['customer_ids'])
            ->pluck('id')
            ->all();

        if (empty($ids)) {
            return back()->with('error', 'None of the selected clients belong to your company.');
        }

        $update = ['salesperson_id' => $salesperson->id];

        if (! empty($validated['ranking'])) {
            $update['ranking'] = $validated['ranking'];
            $update['ranking_updated_at'] = now();
        }

        DB::transaction(function () use ($ids, $update) {
            foreach (array_chunk($ids, 500) as $chunk) {
                // read first when the level changes, so the KPIs know what each client
                // moved from rather than only where it landed
                if (isset($update['ranking'])) {
                    $before = Customer::whereIn('id', $chunk)->get(['id', 'client_id', 'salesperson_id', 'ranking']);

                    foreach ($before as $customer) {
                        CustomerRankingHistory::record(
                            $customer,
                            $customer->ranking,
                            $update['ranking'],
                            auth()->id()
                        );
                    }
                }

                Customer::whereIn('id', $chunk)->update($update);
            }
        });

        return back()->with(
            'success',
            count($ids) . ' client' . (count($ids) === 1 ? '' : 's') . ' assigned to ' . $salesperson->name . '.'
        );
    }

    /** Users of this company who hold the salesperson role. */
    private function salespeople($clientId)
    {
        return User::where('client_id', $clientId)
            ->role('salesperson')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
