<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Loadpackage;
use Illuminate\Support\Facades\Auth;

/**
 * The customer profile: everything about one client on a single screen, in the shape
 * finance and the directors read it.
 *
 * A customer can send cargo under several company names, so the profile is anchored on
 * the customer record and every load, container, invoice and payment that points at it.
 *
 * Money is never invented per container: an invoice is the thing that is charged and
 * paid. Each cargo row shows the value of its own invoiced loads and which invoice
 * carries it; the invoices table underneath holds the totals, the amount paid and the
 * balance.
 */
class CustomerProfileController extends Controller
{
    protected $data = [];

    protected $fms_id = null;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
            }

            return $next($request);
        });
    }

    public function show($customer)
    {
        // 404 rather than 403: another company's customer id should stay unguessable
        $client = Customer::where('client_id', $this->fms_id)
            ->with('salesperson')
            ->find($customer);

        abort_unless($client, 404);

        $loads = Loadpackage::where('client_id', $this->fms_id)
            ->where('customer_id', $client->id)
            ->with(['loadpackagetype', 'unittype', 'invoiceLoads.invoice'])
            ->orderByDesc('created_at')
            ->get();

        $containers = Container::where('client_id', $this->fms_id)
            ->whereIn('id', $loads->pluck('container_id')->filter()->unique()->values()->all())
            ->get()
            ->keyBy('id');

        // Full or loose is what was picked on the load form, not whether the load happens
        // to have a container: a shared container carries several customers' loose cargo.
        $fullLoads = $loads->filter(fn ($load) => $load->isFullContainer());
        $looseLoads = $loads->reject(fn ($load) => $load->isFullContainer());

        $fullCargo = $fullLoads->groupBy('container_id')
            ->map(function ($group, $containerId) use ($containers) {
                return $this->cargoBucket($containers->get($containerId), $group);
            })
            ->sortByDesc('volume')
            ->values();

        $looseCargo = $this->cargoBucket(null, $looseLoads->values());

        $invoices = Invoice::where('client_id', $this->fms_id)
            ->where('customer_id', $client->id)
            ->with(['invoicePayments', 'invoiceLoads.loadPackage'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Invoice $invoice) {
                $paid = (float) $invoice->invoicePayments->sum('amount_received');
                $due = (float) $invoice->total_amount + (float) $invoice->total_transportfee;

                return [
                    'id'         => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'date'       => $invoice->created_at,
                    'status'     => (int) $invoice->status,
                    'due'        => $due,
                    'paid'       => $paid,
                    'balance'    => max($due - $paid, 0),
                    'cbm_price'  => $invoice->cbm_price,
                    'loads'      => $invoice->invoiceLoads->count(),
                ];
            });

        $payments = $invoices->isEmpty()
            ? collect()
            : Invoice::whereIn('id', $invoices->pluck('id'))
                ->get()
                ->flatMap(function (Invoice $invoice) {
                    return $invoice->invoicePayments->map(function ($payment) use ($invoice) {
                        return [
                            'invoice_no' => $invoice->invoice_no,
                            'date'       => $payment->payment_date,
                            'amount'     => (float) $payment->amount_received,
                            'method'     => $payment->payment_method,
                            'reference'  => $payment->reference_no,
                        ];
                    });
                })
                ->sortByDesc('date')
                ->values();

        $this->data['customer'] = $client;
        // a loose load can still travel inside a container; the number is shown so the
        // warehouse can find it
        $this->data['containerNumbers'] = $containers->pluck('container_number', 'id');
        $this->data['fullCargo'] = $fullCargo;
        $this->data['looseCargo'] = $looseCargo;
        $this->data['invoices'] = $invoices;
        $this->data['payments'] = $payments;
        $this->data['totals'] = [
            'loads'      => $loads->count(),
            'containers' => $fullCargo->count(),
            'loose'      => $looseCargo['loads']->count(),
            'invoiced'   => $invoices->sum('due'),
            'paid'       => $invoices->sum('paid'),
            'balance'    => $invoices->sum('balance'),
            'volume'     => round($loads->sum(fn ($load) => (float) $load->load_volume), 2),
            'weight'     => round($loads->sum(function ($load) {
                return $load->verified_weight_value !== null && $load->verified_weight_value !== ''
                    ? (float) $load->verified_weight_value
                    : (float) $load->load_weight_value;
            }), 2),
        ];

        return view('dashboards.admin.customers.profile', $this->data);
    }

    /**
     * One container (or the loose pile when $container is null): its loads, the volume
     * and weight they add up to, the value of their invoiced lines and the invoices
     * that carry them.
     */
    private function cargoBucket($container, $group): array
    {
        $loads = $group instanceof \Illuminate\Support\Collection ? $group : collect();

        $invoices = $loads
            ->flatMap(fn ($load) => $load->invoiceLoads)
            ->map(fn ($invoiceLoad) => $invoiceLoad->invoice)
            ->filter()
            ->unique('id')
            ->values();

        return [
            'container'    => $container,
            'loads'        => $loads,
            'volume'       => round($loads->sum(fn ($load) => (float) $load->load_volume), 2),
            'weight'       => round($loads->sum(function ($load) {
                return $load->verified_weight_value !== null && $load->verified_weight_value !== ''
                    ? (float) $load->verified_weight_value
                    : (float) $load->load_weight_value;
            }), 2),
            // the value of the lines this cargo was invoiced on; payments are recorded
            // against the invoice, not the container
            'value'        => round($loads->sum(fn ($load) => (float) $load->invoiceLoads->sum('load_price')), 2),
            'invoices'     => $invoices,
            'uninvoiced'   => $loads->filter(fn ($load) => $load->invoiceLoads->isEmpty())->count(),
        ];
    }
}
