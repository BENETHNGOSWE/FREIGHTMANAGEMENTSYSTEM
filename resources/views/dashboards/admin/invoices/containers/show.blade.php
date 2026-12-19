@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Invoices — Container {{ $container->container_number }}</h2>
                <p class="mb-1">
                    <a href="{{ route('admin.invoice.container') }}" class="text-primary">Send Invoices by Container</a>
                    / <span class="text-primary">{{ $container->container_number }}</span>
                </p>
                <p class="mb-0">
                    {{ $invoices->count() }} invoice(s) — {{ $container->container_size }},
                    {{ $container->container_status }}
                </p>
            </div>
            <a href="{{ route('admin.invoice.container') }}" class="btn btn-light">Back</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title mb-0">Invoices of this container</h4>
                        <span class="badge light badge-info">{{ $invoices->count() }} customers</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless table-hover">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Invoice</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Paid</th>
                                        <th class="text-end">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($invoices as $invoice)
                                        @php
                                            $total = $invoice->amountDue();
                                            $paid = $invoice->totalReceived();
                                            $balance = max($invoice->balanceDue(), 0);
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ trim(optional($invoice->customer)->customer_firstname . ' ' . optional($invoice->customer)->customer_lastname) ?: '—' }}</strong>
                                                <br><small class="text-muted">{{ optional($invoice->customer)->phone ?? 'no phone' }}</small>
                                                @if($total <= 0)
                                                    <br><span class="badge light badge-warning">Not priced yet</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.show.invoice', $invoice) }}" class="text-primary">
                                                    {{ strtoupper($invoice->invoice_no) }}
                                                </a>
                                            </td>
                                            <td class="text-end">{{ number_format($total, 2) }}</td>
                                            <td class="text-end">{{ number_format($paid, 2) }}</td>
                                            <td class="text-end">{{ number_format($balance, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4">
                                                No invoice bills cargo from this container yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted mb-0">
                            Figures are read from the invoice at the moment of sending. An invoice marked
                            <span class="badge light badge-warning">Not priced yet</span> still shows 0.00 —
                            price it first on the invoice list.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Send the invoice message</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.invoice.container.send', $container->id) }}">
                            @csrf

                            <div class="form-group">
                                <label for="message">Message</label>
                                <textarea name="message" id="message" rows="6" class="form-control"
                                          maxlength="480" required>{{ old('message', $defaultMessage) }}</textarea>
                                <small class="text-muted d-block mt-1">
                                    Each customer gets his own values. You may use:
                                    <code>@{{ customer_firstname }}</code>,
                                    <code>@{{ customer_lastname }}</code>,
                                    <code>@{{ customer_no }}</code>,
                                    <code>@{{ invoice_no }}</code>,
                                    <code>@{{ container_number }}</code>,
                                    <code>@{{ total }}</code>,
                                    <code>@{{ paid }}</code>,
                                    <code>@{{ balance }}</code>
                                </small>
                            </div>

                            <div class="alert alert-info py-2">
                                This sends <strong>{{ $invoices->count() }}</strong> message(s), one per
                                invoice, to the customers of container {{ $container->container_number }}.
                                Every send is logged in the Message List with its delivery status.
                            </div>

                            <button type="submit" class="btn btn-primary"
                                    @if($invoices->isEmpty()) disabled @endif>
                                Send {{ $invoices->count() }} invoice message(s)
                            </button>
                            <a href="{{ route('admin.message.index') }}" class="btn btn-light">Message List</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
