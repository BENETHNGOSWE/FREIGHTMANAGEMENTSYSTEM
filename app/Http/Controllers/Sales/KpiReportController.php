<?php

namespace App\Http\Controllers\Sales;

use App\Exports\SalesKpiExport;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerRankingHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * KPI report for the sales manager: one row per salesperson for one month, and the
 * same data as an Excel sheet.
 *
 * Ranking movement comes from customer_ranking_histories, which is written every time
 * a client changes level (the salesperson doing it, or the manager in a bulk assign).
 * Orders are invoices issued inside the month for the clients that salesperson owns.
 */
class KpiReportController extends Controller
{
    protected $data = [];

    public function __construct()
    {
        $this->middleware('SalesManager');
    }

    public function index(Request $request)
    {
        $clientId = auth()->user()->client_id;

        [$start, $month] = $this->month($request);
        $salespersonId = $request->query('salesperson');
        $target = (float) $request->query('target', 0);

        $this->data['month'] = $start;
        $this->data['monthValue'] = $month;
        $this->data['salespeople'] = $this->salespeople($clientId);
        $this->data['selectedSalesperson'] = $salespersonId;
        $this->data['target'] = $target;
        $this->data['rows'] = $this->buildRows($clientId, $start, $salespersonId, $target);
        $this->data['totals'] = $this->totals($this->data['rows']);

        return view('dashboards.sales.kpi.index', $this->data);
    }

    public function export(Request $request)
    {
        $clientId = auth()->user()->client_id;

        [$start, $month] = $this->month($request);
        $salespersonId = $request->query('salesperson');
        $target = (float) $request->query('target', 0);

        $rows = $this->buildRows($clientId, $start, $salespersonId, $target);

        $person = $salespersonId
            ? optional($this->salespeople($clientId)->firstWhere('id', (int) $salespersonId))->name
            : null;

        $file = 'sales-kpi-' . $start->format('Y-m')
            . ($person ? '-' . \Illuminate\Support\Str::slug($person) : '-all-salespeople')
            . '.xlsx';

        return Excel::download(new SalesKpiExport($rows, $start, $person, $target), $file);
    }

    private function month(Request $request): array
    {
        $month = (string) $request->query('month', '');
        $start = now()->startOfMonth();

        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            try {
                $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
            } catch (\Exception $e) {
                $start = now()->startOfMonth();
            }
        }

        return [$start, $start->format('Y-m')];
    }

    private function salespeople($clientId)
    {
        return User::where('client_id', $clientId)
            ->role('salesperson')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function buildRows($clientId, Carbon $start, $salespersonId, float $target): array
    {
        $end = $start->copy()->endOfMonth();

        $people = $this->salespeople($clientId);

        if ($salespersonId !== null && $salespersonId !== '') {
            $people = $people->where('id', (int) $salespersonId)->values();
        }

        $ids = $people->pluck('id')->all();

        if (empty($ids)) {
            return [];
        }

        $assigned = Customer::where('client_id', $clientId)
            ->whereIn('salesperson_id', $ids)
            ->selectRaw('salesperson_id, COUNT(*) as total')
            ->groupBy('salesperson_id')
            ->pluck('total', 'salesperson_id');

        $newClients = Customer::where('client_id', $clientId)
            ->whereIn('user_id', $ids)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $stillHigh = Customer::where('client_id', $clientId)
            ->whereIn('salesperson_id', $ids)
            ->where('ranking', 'high')
            ->selectRaw('salesperson_id, COUNT(*) as total')
            ->groupBy('salesperson_id')
            ->pluck('total', 'salesperson_id');

        // Every level change inside the month, one row per client.
        $history = CustomerRankingHistory::where('client_id', $clientId)
            ->whereIn('salesperson_id', $ids)
            ->whereBetween('created_at', [$start, $end])
            ->get(['salesperson_id', 'from_ranking', 'to_ranking']);

        $orders = DB::table('invoices')
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->where('invoices.client_id', $clientId)
            ->whereIn('customers.salesperson_id', $ids)
            ->whereBetween('invoices.created_at', [$start, $end])
            ->selectRaw('customers.salesperson_id as sp, COUNT(invoices.id) as total, SUM(invoices.total_amount) as amount')
            ->groupBy('customers.salesperson_id')
            ->get()
            ->keyBy('sp');

        $loads = DB::table('invoice_loads')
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

            $weight = ($load->verified_kg !== null && $load->verified_kg !== '')
                ? $load->verified_kg
                : $load->kg;

            $kg[$load->sp] = ($kg[$load->sp] ?? 0) + (float) $weight;
        }

        $movement = [];
        foreach ($history as $row) {
            $sp = $row->salesperson_id;
            $movement[$sp] = $movement[$sp] ?? [
                'dormant_to_low' => 0,
                'low_to_medium' => 0,
                'medium_to_high' => 0,
                'up' => 0,
                'down' => 0,
            ];

            $up = Customer::rankingPosition($row->to_ranking) < Customer::rankingPosition($row->from_ranking);
            $down = Customer::rankingPosition($row->to_ranking) > Customer::rankingPosition($row->from_ranking);

            if ($row->from_ranking === 'dormant' && $row->to_ranking === 'low') {
                $movement[$sp]['dormant_to_low']++;
            }
            if ($row->from_ranking === 'low' && $row->to_ranking === 'medium') {
                $movement[$sp]['low_to_medium']++;
            }
            if ($row->from_ranking === 'medium' && $row->to_ranking === 'high') {
                $movement[$sp]['medium_to_high']++;
            }
            if ($up) {
                $movement[$sp]['up']++;
            }
            if ($down) {
                $movement[$sp]['down']++;
            }
        }

        $rows = [];

        foreach ($people as $person) {
            $id = $person->id;
            $move = $movement[$id] ?? [
                'dormant_to_low' => 0,
                'low_to_medium' => 0,
                'medium_to_high' => 0,
                'up' => 0,
                'down' => 0,
            ];

            $assignedCount = (int) ($assigned[$id] ?? 0);
            $upCount = $move['up'];
            $downCount = $move['down'];
            $highNow = (int) ($stillHigh[$id] ?? 0);
            $orderCount = (int) (optional($orders->get($id))->total ?? 0);
            $cbmValue = round($cbm[$id] ?? 0, 2);

            $rows[] = [
                'id'                => $id,
                'name'              => $person->name,
                'email'             => $person->email,
                'assigned'          => $assignedCount,
                'new_clients'       => (int) ($newClients[$id] ?? 0),
                'dormant_to_low'    => $move['dormant_to_low'],
                'low_to_medium'     => $move['low_to_medium'],
                'medium_to_high'    => $move['medium_to_high'],
                'moved_up'          => $upCount,
                'moved_down'        => $downCount,
                'high_retained'     => max($highNow - $downCount, 0),
                'not_moved'         => max($assignedCount - $upCount - $downCount, 0),
                'orders'            => $orderCount,
                'cbm'               => $cbmValue,
                'kg'                => round($kg[$id] ?? 0, 2),
                'invoiced'          => round((float) (optional($orders->get($id))->amount ?? 0), 2),
                'commission'        => null,   // filled by hand after the export
                'improvement_pct'   => $assignedCount > 0 ? round($upCount / $assignedCount * 100, 2) : 0,
                'orders_pct'        => $assignedCount > 0 ? round($orderCount / $assignedCount * 100, 2) : 0,
                'cbm_pct'           => $target > 0 ? round($cbmValue / $target * 100, 2) : null,
            ];
        }

        usort($rows, function ($a, $b) {
            return [$b['moved_up'], $b['cbm'], $b['orders']] <=> [$a['moved_up'], $a['cbm'], $a['orders']];
        });

        return $rows;
    }

    private function totals(array $rows): array
    {
        $keys = ['assigned', 'new_clients', 'dormant_to_low', 'low_to_medium', 'medium_to_high',
            'moved_up', 'moved_down', 'high_retained', 'not_moved', 'orders', 'cbm', 'kg', 'invoiced'];

        $totals = [];

        foreach ($keys as $key) {
            $totals[$key] = array_sum(array_column($rows, $key));
        }

        return $totals;
    }
}
