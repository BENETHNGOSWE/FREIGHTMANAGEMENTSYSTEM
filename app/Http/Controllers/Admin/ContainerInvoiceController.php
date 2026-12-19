<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clientactivename;
use App\Models\Container;
use App\Models\Customermessage;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\Sendername;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Send the invoices of one container to the customers holding that cargo.
 *
 * The prices are still filled by hand, invoice by invoice (the container filter on
 * the invoice list is there for that). This screen only takes the invoices that are
 * already priced and sends each customer his own figures — the same figures the
 * Final Invoice PDF prints, because both read the invoice record.
 */
class ContainerInvoiceController extends Controller
{
    protected $data = [];

    protected $fms_id = null;

    /** Same roles that may open the invoice list. */
    protected $rolesAllowed = ['admin', 'chiefoperation', 'godownmanager', 'Cashier'];

    public function __construct()
    {
        $this->middleware('multiple');
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
                abort_unless(Auth::user()->hasAnyRole($this->rolesAllowed), 403);
            }

            return $next($request);
        });
    }

    public function index()
    {
        $containers = Container::where('client_id', $this->fms_id)
            ->orderByDesc('created_at')
            ->get();

        $invoices = $this->invoicesInContainers($containers->pluck('id')->all());

        // One invoice can carry cargo from more than one container; it then counts in each.
        $counts = [];

        foreach ($invoices as $invoice) {
            $containerIds = $invoice->invoiceLoads
                ->map(fn($invoiceLoad) => optional($invoiceLoad->loadpackage)->container_id)
                ->filter()
                ->unique();

            foreach ($containerIds as $containerId) {
                $counts[$containerId]['invoices'] = ($counts[$containerId]['invoices'] ?? 0) + 1;
                $counts[$containerId]['customers'][$invoice->customer_id] = true;
            }
        }

        $this->data['containers']   = $containers;
        $this->data['counts']       = $counts;
        $this->data['messageLimit'] = (int) (Customermessage::where('client_id', $this->fms_id)->value('messageamount') ?? 0);
        $this->data['messageCount'] = Message::where('client_id', $this->fms_id)->count();

        return view('dashboards.admin.invoices.containers.index', $this->data);
    }

    public function show($container)
    {
        $record = Container::where('client_id', $this->fms_id)->find($container);

        abort_unless($record, 404);

        $invoices = $this->invoicesOfContainer($record);

        $this->data['container']      = $record;
        $this->data['invoices']       = $invoices;
        $this->data['defaultMessage'] = $this->defaultMessage($record);
        $this->data['messageLimit']   = (int) (Customermessage::where('client_id', $this->fms_id)->value('messageamount') ?? 0);
        $this->data['messageCount']   = Message::where('client_id', $this->fms_id)->count();

        return view('dashboards.admin.invoices.containers.show', $this->data);
    }

    public function send(Request $request, $container)
    {
        $record = Container::where('client_id', $this->fms_id)->find($container);

        abort_unless($record, 404);

        $validated = $request->validate([
            'message' => 'required|string|max:480',
        ]);

        $invoices = $this->invoicesOfContainer($record);

        if ($invoices->isEmpty()) {
            return back()->with('error', 'No invoice is linked to container ' . $record->container_number . ' yet.');
        }

        // Only invoices that can actually be sent: the customer must exist and have a phone.
        $sendable = $invoices->filter(fn($invoice) => $invoice->customer && trim((string) $invoice->customer->phone) !== '');

        $skipped = $invoices->count() - $sendable->count();

        if ($sendable->isEmpty()) {
            return back()->with('error', 'None of the invoices in container ' . $record->container_number
                . ' has a customer phone number. Nothing was sent.');
        }

        // Same allowance rule as every other message screen: never send past the plan.
        $limit = (int) (Customermessage::where('client_id', $this->fms_id)->value('messageamount') ?? 0);
        $used  = Message::where('client_id', $this->fms_id)->count();

        if ($limit > 0 && ($used + $sendable->count()) > $limit) {
            return back()->with('error', 'This would send ' . $sendable->count() . ' messages and only '
                . max($limit - $used, 0) . ' remain on the plan. Nothing was sent.');
        }

        // The gateway wants a sender ID; it comes from the active name of this client.
        $activeName = Clientactivename::where('client_id', $this->fms_id)->first();
        $senderId = $activeName
            ? (Sendername::find($activeName->sendername_id)->name ?? null)
            : null;

        $sent = 0;
        $failed = 0;

        foreach ($sendable as $invoice) {
            $text = strip_tags(str_replace(
                array_keys($this->placeholders($invoice, $record)),
                array_values($this->placeholders($invoice, $record)),
                $validated['message']
            ));

            // One bad number must never stop the rest of the container.
            try {
                $response = sendMessage([$invoice->customer->phone], $text, $senderId);
                $delivered = (bool) ($response['success'] ?? false);
            } catch (\Throwable $e) {
                \Log::warning('Invoice SMS failed for ' . $invoice->customer->phone . ': ' . $e->getMessage());
                $delivered = false;
            }

            Message::create([
                'customer_number' => $invoice->customer->phone,
                'content'         => $text,
                'status'          => $delivered ? 'delivered' : 'failed',
                'client_id'       => $this->fms_id,
            ]);

            $delivered ? $sent++ : $failed++;
        }

        $summary = $sent . ' invoice message(s) sent for container ' . $record->container_number
            . ($failed > 0 ? ', ' . $failed . ' failed (see the message list)' : '')
            . ($skipped > 0 ? ', ' . $skipped . ' skipped for a missing phone number' : '')
            . '.';

        return back()->with($failed > 0 ? 'error' : 'success', $summary);
    }

    /** Every invoice whose cargo sits in one of the given containers. */
    protected function invoicesInContainers(array $containerIds)
    {
        if (empty($containerIds)) {
            return collect();
        }

        return Invoice::where('client_id', $this->fms_id)
            ->whereHas('invoiceLoads.loadpackage', function ($query) use ($containerIds) {
                $query->whereIn('container_id', $containerIds);
            })
            ->with(['customer', 'invoiceLoads.loadpackage', 'invoicePayments'])
            ->get();
    }

    protected function invoicesOfContainer(Container $container)
    {
        return $this->invoicesInContainers([$container->id])
            ->sortBy(fn($invoice) => strtolower((string) optional($invoice->customer)->customer_firstname))
            ->values();
    }

    /** What {{ placeholder }} turns into for one customer's invoice. */
    protected function placeholders(Invoice $invoice, Container $container): array
    {
        $customer = $invoice->customer;

        return [
            '{{ customer_firstname }}' => (string) optional($customer)->customer_firstname,
            '{{ customer_lastname }}'  => (string) optional($customer)->customer_lastname,
            '{{ customer_no }}'        => (string) optional($customer)->customer_no,
            '{{ invoice_no }}'         => strtoupper((string) $invoice->invoice_no),
            '{{ container_number }}'   => (string) $container->container_number,
            '{{ total }}'              => number_format($invoice->amountDue(), 2),
            '{{ paid }}'               => number_format($invoice->totalReceived(), 2),
            '{{ balance }}'            => number_format(max($invoice->balanceDue(), 0), 2),
        ];
    }

    protected function defaultMessage(Container $container): string
    {
        return 'Ndugu {{ customer_firstname }}, mzigo wako kwenye container '
            . $container->container_number
            . ' umefika. Invoice {{ invoice_no }}: jumla {{ total }}, umelipa {{ paid }}, salio {{ balance }}. Asante.';
    }
}
