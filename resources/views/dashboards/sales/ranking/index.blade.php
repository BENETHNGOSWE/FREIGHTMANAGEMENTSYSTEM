@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Client Ranking</h2>
                <p class="mb-1">Dashboard / <span class="text-primary">My Clients</span></p>
            </div>
            <form method="GET" action="{{ route('sales.client.ranking') }}" class="d-flex" style="gap:8px;">
                @if($level)
                    <input type="hidden" name="level" value="{{ $level }}">
                @endif
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Name, number, phone or email" style="min-width:280px;">
                <button class="btn btn-primary" type="submit">Search</button>
                @if($search || $level)
                    <a href="{{ route('sales.client.ranking') }}" class="btn btn-light">Clear</a>
                @endif
            </form>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if($portfolioSize === 0)
            <div class="alert alert-info">
                No clients have been assigned to you yet. Your sales manager assigns clients to
                salespeople; clients you create yourself from the Leads screens land here automatically.
            </div>
        @endif

        {{-- The four buckets --}}
        <div class="row">
            @foreach($rankings as $key => $label)
                <div class="col-xl-3 col-sm-6">
                    <a href="{{ route('sales.client.ranking', ['level' => $key, 'q' => $search ?: null]) }}">
                        <div class="card">
                            <div class="card-body">
                                <div class="media align-items-center">
                                    <div class="media-body mr-3">
                                        <h2 class="fs-34 text-black font-w600">{{ $counts[$key] }}</h2>
                                        <span>{{ $label }} clients</span>
                                    </div>
                                    <i class="fa fa-users text-{{ $colours[$key] }}" style="font-size:40px;"></i>
                                </div>
                            </div>
                            <div class="progress rounded-0" style="height:4px;">
                                <div class="progress-bar rounded-0 bg-{{ $colours[$key] }}"
                                     style="width:100%; height:4px;" role="progressbar"></div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h4 class="card-title mb-1">
                                @if($level)
                                    {{ $rankings[$level] }} clients
                                @else
                                    My clients
                                @endif
                            </h4>
                            <p class="mb-0">
                                Portfolio: <strong>{{ $portfolioSize }}</strong> clients &nbsp;·&nbsp;
                                Orders this month: <strong>{{ $ordersThisMonth }}</strong>
                            </p>
                        </div>
                        @if($level)
                            <a href="{{ route('sales.client.ranking', ['q' => $search ?: null]) }}"
                               class="btn btn-light">Show all levels</a>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-borderless table-hover">
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Contact</th>
                                    <th class="text-center">Ranking</th>
                                    <th class="text-center">Orders this month</th>
                                    <th class="text-center">Orders total</th>
                                    <th class="text-center">Last order</th>
                                    <th class="text-center">Move to</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customers as $customer)
                                    <tr>
                                        <td>
                                            <strong>{{ trim($customer->customer_firstname . ' ' . $customer->customer_lastname) }}</strong>
                                            @if($customer->customer_no)
                                                <br><small class="text-muted">{{ $customer->customer_no }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $customer->phone }}
                                            @if($customer->customer_email)
                                                <br><small class="text-muted">{{ $customer->customer_email }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge light badge-{{ $colours[$customer->ranking] ?? 'secondary' }}">
                                                {{ $rankings[$customer->ranking] ?? 'Dormant' }}
                                            </span>
                                        </td>
                                        <td class="text-center">{{ $customer->orders_this_month }}</td>
                                        <td class="text-center">{{ $customer->orders_total }}</td>
                                        <td class="text-center">
                                            {{ $customer->invoices_max_created_at
                                                ? \Carbon\Carbon::parse($customer->invoices_max_created_at)->format('d M Y')
                                                : '—' }}
                                        </td>
                                        <td class="text-center">
                                            <form method="POST"
                                                  action="{{ route('sales.client.ranking.update', $customer->id) }}"
                                                  class="d-flex justify-content-center" style="gap:6px;">
                                                @csrf
                                                <select name="ranking" class="form-control form-control-sm" style="width:130px;">
                                                    @foreach($rankings as $key => $label)
                                                        <option value="{{ $key }}" @selected($customer->ranking === $key)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            Nothing here yet
                                            @if($level)
                                                — no {{ strtolower($rankings[$level]) }} clients assigned to you
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $customers->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
