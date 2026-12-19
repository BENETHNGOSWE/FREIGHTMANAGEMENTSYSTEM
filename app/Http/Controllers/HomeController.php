<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Owner\OwnerController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Manager\ManagerDashboardController;
use App\Http\Controllers\KodaSMS\SMSManagerDashboardController;
use App\Http\Controllers\Chiefoperation\ChiefOperationController;
use App\Http\Controllers\Godownmanager\GodownmanagerDashboardController;
use App\Http\Controllers\Sales\SalesDashboardController;
use App\Http\Controllers\Reception\ReceptionDashboardController;
use App\Http\Controllers\Cashier\CashierDashboardController;

use App\Models\Customer;
use App\Models\Customercategory;
use App\Models\Invoice;
use App\Models\Loadpackage;
use App\Models\Message;
use App\Models\Customermessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    protected $data = [];

    protected $fms_id = null;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('set_freight');
        $this->middleware(function ($request, $next) {
           if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
            }

            return $next($request);
        });
    }

    public function index(Request $request) {
         $clientid = auth()->user()->client_id;
        //  $role = auth()->user()->getRoleNames();
        //  dd($role);
        $this->data['total_customer']=Customer::where('client_id', $this->fms_id)->count();
        $this->data['total_categories']=Customercategory::where('client_id', $this->fms_id)->count();
        $this->data['messentsent'] = Message::where('client_id', $clientid)->where('status', 'delivered')->count();
        $this->data['messagefailed'] = Message::where('client_id', $clientid)->where('status', 'failed')->count();
        $this->data['messageLimit'] = Customermessage::where('client_id', $clientid)->value('messageamount') ?? 0;
        $this->data['pendingInvoices'] = Invoice::where('client_id', $clientid)->where('status', 0)->count();
        $this->data['fullPaidInvoices'] = Invoice::where('client_id', $clientid)->where('status', 1)->count();
        $this->data['partialPaidInvoices'] = Invoice::where('client_id', $clientid)->where('status', 2)->count();
        $this->data['topCustomers'] = Customer::where('client_id', $clientid)->withCount('loadpackages')->orderByDesc('loadpackages_count')->take(5)->get();

        // Salespersons also get their own portfolio on the dashboard: the five clients
        // buying the most, and the five that need chasing. Scoped to salesperson_id,
        // never the whole company.
        if (auth()->user()->hasRole('salesperson')) {
            $mine = Customer::where('client_id', $clientid)
                ->where('salesperson_id', auth()->id());

            // The chart above the tables is company-wide by default; a salesperson must
            // not see another salesperson's clients in it either.
            $this->data['topCustomers'] = (clone $mine)
                ->withCount('loadpackages')
                ->orderByDesc('loadpackages_count')
                ->take(5)
                ->get();

            $this->data['myPortfolioSize'] = (clone $mine)->count();
            $this->data['myRankingCounts'] = (clone $mine)
                ->selectRaw('ranking, count(*) as total')
                ->groupBy('ranking')
                ->pluck('total', 'ranking')
                ->all();

            $this->data['myTopClients'] = (clone $mine)
                ->withCount('invoices')
                ->withMax('invoices', 'created_at')
                ->orderByDesc('invoices_count')
                ->orderBy('customer_firstname')
                ->take(5)
                ->get();

            $this->data['myLowClients'] = (clone $mine)
                ->whereIn('ranking', ['low', 'dormant'])
                ->withCount('invoices')
                ->withMax('invoices', 'created_at')
                ->orderBy('invoices_count')
                ->orderBy('customer_firstname')
                ->take(5)
                ->get();
        }
        $this->data['customersPerMonth'] = Loadpackage::where('client_id', $clientid)->selectRaw('EXTRACT(YEAR FROM created_at) as year, EXTRACT(MONTH FROM created_at) as month, COUNT(DISTINCT customer_id) as customer_count')->groupByRaw('EXTRACT(YEAR FROM created_at), EXTRACT(MONTH FROM created_at)')->orderByRaw('EXTRACT(YEAR FROM created_at), EXTRACT(MONTH FROM created_at)')->get();
        // Sales manager: how the salespeople performed in the chosen month. Orders are
        // counted from invoices issued in that month for clients the salesperson owns;
        // CBM / KG come from the loads on those invoices.
        if (auth()->user()->hasRole('SalesManager')) {
            $this->data = array_merge($this->data, $this->salesTeamPerformance($clientid, $request));
        }

        return view('dashboards.dynamic_dashboard',$this->data);
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    // public function index()
    // {
    //     $role = auth()->user()->getRoleNames()->first();
    //     if (!$role && session()->has('impersonator_id')) {
    //         $role = 'admin';
    //     }

    //     switch ($role) {
    //         case 'owner':
    //             return $this->ownerDashboard();

    //         case 'admin':
    //             return $this->adminDashboard();

    //         case 'chiefoperation':
    //             return $this->chiefoperationDashboard();

    //         case 'manager':
    //             return $this->managerDashboard();

    //         case 'godownmanager':
    //             return $this->GodownmanagerDashboard();

    //         case 'kodasmspackage':
    //             return $this->smsadminDashboard();

    //         case 'salesperson':
    //             return $this->salesadminDashboard();

    //         case 'SalesManager':
    //             return $this->salesadminDashboard();  
                
    //         case 'receptionist':
    //             return $this->receptionDashboard();   
                
    //         case 'Cashier':
    //             return $this->cashierDashboard();    

    //         default:
    //             return view('home');
    //     }
    // }

    // public function ownerDashboard()
    // {
    //     $dashboard = new OwnerController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function adminDashboard()
    // {
    //     $dashboard = new AdminDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function chiefoperationDashboard()
    // {
    //     $dashboard = new ChiefOperationController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function managerDashboard()
    // {
    //     $dashboard = new ManagerDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function GodownmanagerDashboard()
    // {
    //     $dashboard = new GodownmanagerDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function smsadminDashboard()
    // {
    //     $dashboard = new SMSManagerDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function salesadminDashboard()
    // {
    //     $dashboard = new SalesDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function receptionDashboard()
    // {
    //     $dashboard = new ReceptionDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }

    // public function cashierDashboard()
    // {
    //     $dashboard = new CashierDashboardController();
    //     return $dashboard->index($this->fms_id);
    // }
    /**
     * Top and low salespeople for one month: new clients found, invoices closed,
     * and the CBM / KG those invoices carried.
     */
    private function salesTeamPerformance($clientId, Request $request): array
    {
        $month = (string) $request->query('month', '');
        $start = now()->startOfMonth();

        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            try {
                $start = \Carbon\Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
            } catch (\Exception $e) {
                $start = now()->startOfMonth();
            }
        }

        $end = $start->copy()->endOfMonth();

        $salespeople = \App\Models\User::where('client_id', $clientId)
            ->role('salesperson')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $ids = $salespeople->pluck('id')->all();

        if (empty($ids)) {
            return [
                'teamMonth'   => $start,
                'teamTop'     => collect(),
                'teamLow'     => collect(),
                'teamHasNone' => true,
            ];
        }

        // new clients he registered himself during the month
        $newClients = \App\Models\Customer::where('client_id', $clientId)
            ->whereIn('user_id', $ids)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        // the portfolio he holds right now
        $portfolio = \App\Models\Customer::where('client_id', $clientId)
            ->whereIn('salesperson_id', $ids)
            ->selectRaw('salesperson_id, COUNT(*) as total')
            ->groupBy('salesperson_id')
            ->pluck('total', 'salesperson_id');

        // invoices issued during the month for his clients
        $orders = \Illuminate\Support\Facades\DB::table('invoices')
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->where('invoices.client_id', $clientId)
            ->whereIn('customers.salesperson_id', $ids)
            ->whereBetween('invoices.created_at', [$start, $end])
            ->selectRaw('customers.salesperson_id as sp, COUNT(invoices.id) as total, SUM(invoices.total_amount) as amount')
            ->groupBy('customers.salesperson_id')
            ->get()
            ->keyBy('sp');

        // the loads those invoices carried: summed in PHP so a stray non-numeric
        // weight cannot blow up the whole dashboard
        $loads = \Illuminate\Support\Facades\DB::table('invoice_loads')
            ->join('invoices', 'invoices.id', '=', 'invoice_loads.invoice_id')
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->join('loadpackages', 'loadpackages.id', '=', 'invoice_loads.loadpackage_id')
            ->where('invoices.client_id', $clientId)
            ->whereIn('customers.salesperson_id', $ids)
            ->whereBetween('invoices.created_at', [$start, $end])
            ->select(
                'customers.salesperson_id as sp',
                'loadpackages.load_volume as cbm',
                'loadpackages.load_weight_value as kg',
                'loadpackages.verified_weight_value as verified_kg'
            )
            ->get();

        $cbm = [];
        $kg = [];
        foreach ($loads as $load) {
            $cbm[$load->sp] = ($cbm[$load->sp] ?? 0) + (float) $load->cbm;
            $weight = $load->verified_kg !== null && $load->verified_kg !== ''
                ? $load->verified_kg
                : $load->kg;
            $kg[$load->sp] = ($kg[$load->sp] ?? 0) + (float) $weight;
        }

        $rows = $salespeople->map(function ($person) use ($newClients, $portfolio, $orders, $cbm, $kg) {
            return [
                'id'            => $person->id,
                'name'          => $person->name,
                'email'         => $person->email,
                'new_clients'   => (int) ($newClients[$person->id] ?? 0),
                'portfolio'     => (int) ($portfolio[$person->id] ?? 0),
                'orders'        => (int) (optional($orders->get($person->id))->total ?? 0),
                'amount'        => (float) (optional($orders->get($person->id))->amount ?? 0),
                'cbm'           => round($cbm[$person->id] ?? 0, 2),
                'kg'            => round($kg[$person->id] ?? 0, 2),
            ];
        });

        $top = $rows->sort(function ($a, $b) {
            return [$b['orders'], $b['cbm'], $b['new_clients']] <=> [$a['orders'], $a['cbm'], $a['new_clients']];
        })->take(5)->values();

        $low = $rows->reject(fn ($row) => $top->contains('id', $row['id']))
            ->sort(function ($a, $b) {
                return [$a['orders'], $a['cbm'], $a['new_clients']] <=> [$b['orders'], $b['cbm'], $b['new_clients']];
            })
            ->take(5)
            ->values();

        return [
            'teamMonth'   => $start,
            'teamTop'     => $top,
            'teamLow'     => $low,
            'teamHasNone' => false,
        ];
    }
}
