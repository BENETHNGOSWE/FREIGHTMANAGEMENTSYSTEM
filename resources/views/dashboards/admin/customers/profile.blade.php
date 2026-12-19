@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">
                    {{ strtoupper(trim($customer->customer_firstname . ' ' . $customer->customer_lastname)) }}
                </h2>
                <p class="mb-1">
                    Dashboard / <a href="{{ route('admin.list.customer') }}" class="text-primary">Customers</a> /
                    <span class="text-primary">Profile</span>
                </p>
                <p class="mb-0">
                    @if($customer->customer_no)
                        <strong>{{ $customer->customer_no }}</strong> &nbsp;·&nbsp;
                    @endif
                    {{ $customer->phone }} &nbsp;·&nbsp; {{ $customer->customer_email }}
                </p>
            </div>
            <div class="d-flex" style="gap:8px;">
                <a href="{{ route('admin.create.loadpackage', ['customer_id' => $customer->id]) }}"
                   class="btn btn-primary">+ Add Load</a>
                @if(auth()->user()->hasAnyRole(['admin', 'chiefoperation', 'manager']))
                    <a href="{{ route('admin.edit.customer', $customer) }}" class="btn btn-light">Edit client</a>
                @endif
                <a href="{{ route('admin.list.customer') }}" class="btn btn-light">Back</a>
            </div>
        </div>

        {{-- who he is --}}
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <small class="text-muted">Address</small>
                        <p class="mb-0">{{ $customer->customer_address ?: '—' }}</p>
                        <p class="mb-0">{{ trim(($customer->customer_city ?? '') . ' ' . ($customer->customer_country ?? '')) ?: '' }}</p>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Salesperson</small>
                        <p class="mb-0">{{ $customer->salesperson->name ?? 'Not assigned' }}</p>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Ranking</small>
                        <p class="mb-0">
                            <span class="badge light badge-{{ \App\Models\Customer::RANKING_COLOURS[$customer->ranking] ?? 'secondary' }}">
                                {{ \App\Models\Customer::rankingLabel($customer->ranking) }}
                            </span>
                        </p>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Client since</small>
                        <p class="mb-0">{{ $customer->created_at?->format('d M Y') ?? '—' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- the money line --}}
        <div class="row">
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="fs-34 text-black font-w600">{{ number_format($totals['invoiced'], 2) }}</h2>
                        <span>Total invoiced</span>
                    </div>
                    <div class="progress rounded-0" style="height:4px;">
                        <div class="progress-bar rounded-0 bg-primary" style="width:100%; height:4px;"></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="fs-34 text-success font-w600">{{ number_format($totals['paid'], 2) }}</h2>
                        <span>Paid</span>
                    </div>
                    <div class="progress rounded-0" style="height:4px;">
                        <div class="progress-bar rounded-0 bg-success" style="width:100%; height:4px;"></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="fs-34 text-danger font-w600">{{ number_format($totals['balance'], 2) }}</h2>
                        <span>Balance due</span>
                    </div>
                    <div class="progress rounded-0" style="height:4px;">
                        <div class="progress-bar rounded-0 bg-danger" style="width:100%; height:4px;"></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="fs-34 text-black font-w600">{{ $totals['loads'] }}</h2>
                        <span>
                            Loads — {{ $totals['containers'] }} container(s), {{ $totals['loose'] }} loose
                        </span>
                        <div class="mt-1">
                            <small class="text-muted">
                                {{ number_format($totals['volume'], 2) }} CBM · {{ number_format($totals['weight'], 2) }} KG
                            </small>
                        </div>
                    </div>
                    <div class="progress rounded-0" style="height:4px;">
                        <div class="progress-bar rounded-0 bg-secondary" style="width:100%; height:4px;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- full cargo: one row per container --}}
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">Full cargo (containers)</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>Container</th>
                                <th>Size / status</th>
                                <th class="text-center">Loads</th>
                                <th class="text-center">CBM</th>
                                <th class="text-center">KG</th>
                                <th class="text-right">Value of invoiced loads</th>
                                <th>Invoices</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($fullCargo as $bucket)
                                <tr>
                                    <td>
                                        <strong>{{ $bucket['container']->container_number ?? 'Container removed' }}</strong>
                                        @if($bucket['uninvoiced'] > 0)
                                            <br><small class="text-danger">{{ $bucket['uninvoiced'] }} load(s) not invoiced yet</small>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $bucket['container']->container_size ?? '—' }}
                                        <br><small class="text-muted">{{ $bucket['container']->container_status ?? '' }}</small>
                                    </td>
                                    <td class="text-center">{{ $bucket['loads']->count() }}</td>
                                    <td class="text-center">{{ number_format($bucket['volume'], 2) }}</td>
                                    <td class="text-center">{{ number_format($bucket['weight'], 2) }}</td>
                                    <td class="text-right">{{ number_format($bucket['value'], 2) }}</td>
                                    <td>
                                        @forelse($bucket['invoices'] as $invoice)
                                            <a href="{{ route('admin.show.invoice', $invoice->id) }}" class="badge light badge-info">
                                                {{ $invoice->invoice_no }}
                                            </a>
                                        @empty
                                            <span class="badge light badge-secondary">None</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-3">
                                        No container cargo for this customer. Everything below is loose cargo.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- loose cargo --}}
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">Loose cargo</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>Load no</th>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Container</th>
                                <th class="text-center">CBM</th>
                                <th class="text-center">KG</th>
                                <th class="text-right">Invoiced value</th>
                                <th>Invoice</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($looseCargo['loads'] as $load)
                                <tr>
                                    <td>{{ $load->load_no }}</td>
                                    <td>{{ $load->created_at?->format('d M Y') }}</td>
                                    <td>{{ $load->load_description ?: $load->load_name }}</td>
                                    <td>{{ $load->loadpackagetype->load_type_name ?? '—' }}</td>
                                    <td>
                                        @if($load->container_id)
                                            {{ $containerNumbers[$load->container_id] ?? '—' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-center">{{ number_format((float) $load->load_volume, 2) }}</td>
                                    <td class="text-center">
                                        {{ number_format((float) ($load->verified_weight_value ?: $load->load_weight_value), 2) }}
                                    </td>
                                    <td class="text-right">
                                        {{ number_format((float) $load->invoiceLoads->sum('load_price'), 2) }}
                                    </td>
                                    <td>
                                        @forelse($load->invoiceLoads as $invoiceLoad)
                                            @if($invoiceLoad->invoice)
                                                <a href="{{ route('admin.show.invoice', $invoiceLoad->invoice->id) }}"
                                                   class="badge light badge-info">{{ $invoiceLoad->invoice->invoice_no }}</a>
                                            @endif
                                        @empty
                                            <span class="badge light badge-secondary">Not invoiced</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center py-3">No loose cargo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- invoices: what is charged, what is paid, what remains --}}
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">Invoices</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Date</th>
                                <th class="text-center">Loads</th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Paid</th>
                                <th class="text-right">Balance</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices as $invoice)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.show.invoice', $invoice['id']) }}">{{ $invoice['invoice_no'] }}</a>
                                    </td>
                                    <td>{{ $invoice['date']?->format('d M Y') }}</td>
                                    <td class="text-center">{{ $invoice['loads'] }}</td>
                                    <td class="text-right">{{ number_format($invoice['due'], 2) }}</td>
                                    <td class="text-right text-success">{{ number_format($invoice['paid'], 2) }}</td>
                                    <td class="text-right {{ $invoice['balance'] > 0 ? 'text-danger' : '' }}">
                                        {{ number_format($invoice['balance'], 2) }}
                                    </td>
                                    <td class="text-center">
                                        @if($invoice['status'] === 1)
                                            <span class="badge light badge-success">Fully paid</span>
                                        @elseif($invoice['status'] === 2)
                                            <span class="badge light badge-warning">Partially paid</span>
                                        @else
                                            <span class="badge light badge-danger">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center py-3">No invoice has been raised for this customer.</td></tr>
                            @endforelse
                        </tbody>
                        @if($invoices->isNotEmpty())
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3">TOTAL</td>
                                    <td class="text-right">{{ number_format($totals['invoiced'], 2) }}</td>
                                    <td class="text-right text-success">{{ number_format($totals['paid'], 2) }}</td>
                                    <td class="text-right text-danger">{{ number_format($totals['balance'], 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        {{-- payments received --}}
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">Payments received</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Invoice</th>
                                <th class="text-right">Amount</th>
                                <th>Method</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $payment)
                                <tr>
                                    <td>{{ $payment['date'] ? \Carbon\Carbon::parse($payment['date'])->format('d M Y') : '—' }}</td>
                                    <td>{{ $payment['invoice_no'] }}</td>
                                    <td class="text-right text-success">{{ number_format($payment['amount'], 2) }}</td>
                                    <td>{{ $payment['method'] }}</td>
                                    <td>{{ $payment['reference'] ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-3">Nothing has been paid yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
