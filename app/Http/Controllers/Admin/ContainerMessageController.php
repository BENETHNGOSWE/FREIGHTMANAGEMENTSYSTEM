<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clientactivename;
use App\Models\Container;
use App\Models\Customer;
use App\Models\Customermessage;
use App\Models\Loadpackage;
use App\Models\Message;
use App\Models\Sendername;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One message to everyone whose cargo is in a container.
 *
 * When a container lands, reception writes "mzigo wako umefika" once and every customer
 * with a load inside that container receives it, instead of calling them one by one.
 */
class ContainerMessageController extends Controller
{
    protected $data = [];

    protected $fms_id = null;

    public function __construct()
    {
        $this->middleware('multiple');
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
            }

            return $next($request);
        });
    }

    public function index()
    {
        $containers = Container::where('client_id', $this->fms_id)
            ->orderByDesc('created_at')
            ->get();

        $counts = Loadpackage::where('client_id', $this->fms_id)
            ->whereIn('container_id', $containers->pluck('id'))
            ->whereNotNull('customer_id')
            ->selectRaw('container_id, COUNT(*) as loads, COUNT(DISTINCT customer_id) as customers')
            ->groupBy('container_id')
            ->get()
            ->keyBy('container_id');

        $this->data['containers'] = $containers;
        $this->data['counts'] = $counts;
        $this->data['messageLimit'] = (int) (Customermessage::where('client_id', $this->fms_id)->value('messageamount') ?? 0);
        $this->data['messageCount'] = Message::where('client_id', $this->fms_id)->count();

        return view('dashboards.admin.messages.containers.index', $this->data);
    }

    public function show($container)
    {
        $record = Container::where('client_id', $this->fms_id)->find($container);

        abort_unless($record, 404);

        $loads = Loadpackage::where('client_id', $this->fms_id)
            ->where('container_id', $record->id)
            ->get(['id', 'customer_id']);

        $perCustomer = $loads->groupBy('customer_id')->map->count();

        $customers = Customer::where('client_id', $this->fms_id)
            ->whereIn('id', $perCustomer->keys())
            ->orderBy('customer_firstname')
            ->get();

        $this->data['container'] = $record;
        $this->data['customers'] = $customers;
        $this->data['perCustomer'] = $perCustomer;
        $this->data['messageLimit'] = (int) (Customermessage::where('client_id', $this->fms_id)->value('messageamount') ?? 0);
        $this->data['messageCount'] = Message::where('client_id', $this->fms_id)->count();

        return view('dashboards.admin.messages.containers.show', $this->data);
    }

    public function send(Request $request, $container)
    {
        $record = Container::where('client_id', $this->fms_id)->find($container);

        abort_unless($record, 404);

        $validated = $request->validate([
            'message' => 'required|string|max:480',
        ]);

        $customers = Customer::where('client_id', $this->fms_id)
            ->whereIn('id', Loadpackage::where('client_id', $this->fms_id)
                ->where('container_id', $record->id)
                ->whereNotNull('customer_id')
                ->pluck('customer_id')
                ->unique()
                ->all())
            ->get();

        if ($customers->isEmpty()) {
            return back()->with('error', 'No customer has cargo in container ' . $record->container_number . ' yet.');
        }

        // Same allowance rule as the other message screens: never send past the plan.
        $limit = (int) (Customermessage::where('client_id', $this->fms_id)->value('messageamount') ?? 0);
        $used = Message::where('client_id', $this->fms_id)->count();

        if ($limit > 0 && ($used + $customers->count()) > $limit) {
            return back()->with('error', 'This would send ' . $customers->count() . ' messages and only '
                . max($limit - $used, 0) . ' remain on the plan. Nothing was sent.');
        }

        // The gateway wants a sender ID; it comes from the active name of this client.
        $activeName = Clientactivename::where('client_id', $this->fms_id)->first();
        $senderId = $activeName
            ? (Sendername::find($activeName->sendername_id)->name ?? null)
            : null;

        $sent = 0;
        $failed = 0;

        foreach ($customers as $customer) {
            $text = strip_tags(str_replace(
                ['{{ customer_firstname }}', '{{ customer_lastname }}'],
                [$customer->customer_firstname, $customer->customer_lastname],
                $validated['message']
            ));

            // one bad number must never stop the rest of the container
            try {
                $response = sendMessage([$customer->phone], $text, $senderId);
                $delivered = (bool) ($response['success'] ?? false);
            } catch (\Throwable $e) {
                \Log::warning('Container SMS failed for ' . $customer->phone . ': ' . $e->getMessage());
                $delivered = false;
            }

            Message::create([
                'customer_number' => $customer->phone,
                'content'         => $text,
                'status'          => $delivered ? 'delivered' : 'failed',
                'client_id'       => $this->fms_id,
            ]);

            $delivered ? $sent++ : $failed++;
        }

        $summary = $sent . ' message(s) sent to container ' . $record->container_number
            . ($failed > 0 ? ', ' . $failed . ' failed (see the message list)' : '') . '.';

        return back()->with($failed > 0 ? 'error' : 'success', $summary);
    }
}
