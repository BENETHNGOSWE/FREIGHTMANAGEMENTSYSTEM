<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRankingHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Client Ranking — the salesperson's own portfolio, split into High / Medium / Low /
 * Dormant. A salesperson only ever sees the clients assigned to him; everything
 * else answers 404 so ids stay unguessable across salespeople and tenants.
 */
class ClientRankingController extends Controller
{
    protected $data = [];

    protected $fms_id = null;

    public function __construct()
    {
        $this->middleware('salesperson');
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
            }

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $clientId = auth()->user()->client_id;
        $salespersonId = auth()->id();

        // Either ?level=high or the /high, /medium... menu link, which carries a route
        // default. Anything unknown falls back to showing every level.
        $level = $request->query('level', $request->route('level'));
        if ($level !== null && ! array_key_exists($level, Customer::RANKINGS)) {
            $level = null;
        }

        $search = trim((string) $request->query('q'));

        $base = Customer::query()
            ->where('client_id', $clientId)
            ->where('salesperson_id', $salespersonId);

        // The four cards on top: how big is each bucket right now.
        $counts = [];
        foreach (array_keys(Customer::RANKINGS) as $key) {
            $counts[$key] = (clone $base)->where('ranking', $key)->count();
        }

        $customers = (clone $base)
            ->when($level, fn ($query) => $query->where('ranking', $level))
            ->when($search !== '', function ($query) use ($search) {
                // LOWER(...) LIKE rather than ilike: the site runs on PostgreSQL but the
                // same code has to work on the MySQL installs in the office.
                $like = '%' . strtolower($search) . '%';
                $query->where(function ($inner) use ($like) {
                    $inner->whereRaw('LOWER(customer_firstname) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_lastname) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_no) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(phone) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_email) LIKE ?', [$like]);
                });
            })
            ->withCount(['invoices as orders_this_month' => function ($query) {
                $query->whereBetween('created_at', [
                    Carbon::now()->startOfMonth(),
                    Carbon::now()->endOfMonth(),
                ]);
            }])
            ->withCount('invoices as orders_total')
            ->withMax('invoices', 'created_at')
            ->orderBy('customer_firstname')
            ->paginate(50)
            ->withQueryString();

        $this->data['counts'] = $counts;
        $this->data['rankings'] = Customer::RANKINGS;
        $this->data['colours'] = Customer::RANKING_COLOURS;
        $this->data['customers'] = $customers;
        $this->data['level'] = $level;
        $this->data['search'] = $search;
        $this->data['portfolioSize'] = array_sum($counts);
        // Counted on its own query: joining invoices makes every column on the base
        // query ambiguous (both tables have client_id), so the scope is repeated here
        // with the table name in front.
        $this->data['ordersThisMonth'] = Customer::query()
            ->join('invoices', 'invoices.customer_id', '=', 'customers.id')
            ->where('customers.client_id', $clientId)
            ->where('customers.salesperson_id', $salespersonId)
            ->whereBetween('invoices.created_at', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth(),
            ])
            ->count('invoices.id');

        return view('dashboards.sales.ranking.index', $this->data);
    }

    /**
     * Move one of my clients to another level. The monthly KPI is worked out from
     * these changes, so the level and the moment it changed are both stored.
     */
    public function updateRanking(Request $request, $customer)
    {
        $validated = $request->validate([
            'ranking' => 'required|in:' . implode(',', array_keys(Customer::RANKINGS)),
        ]);

        $record = Customer::where('client_id', auth()->user()->client_id)
            ->where('salesperson_id', auth()->id())
            ->find($customer);

        abort_unless($record, 404);

        if ($record->ranking === $validated['ranking']) {
            return back()->with('info', 'That client is already ' . Customer::rankingLabel($record->ranking) . '.');
        }

        $from = $record->ranking;

        $record->ranking = $validated['ranking'];
        $record->ranking_updated_at = now();
        $record->save();

        // the monthly KPI is built from these rows, so a move is never silent
        CustomerRankingHistory::record($record, $from, $record->ranking, auth()->id());

        return back()->with(
            'success',
            $record->customer_firstname . ' moved from ' . Customer::rankingLabel($from)
            . ' to ' . Customer::rankingLabel($record->ranking) . '.'
        );
    }
}
