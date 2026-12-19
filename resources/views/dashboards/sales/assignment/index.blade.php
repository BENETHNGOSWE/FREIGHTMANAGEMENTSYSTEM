@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Assign Clients</h2>
                <p class="mb-1">Dashboard / <span class="text-primary">Sales</span> / Assign Clients</p>
                <p class="mb-0">
                    <strong>{{ $unassignedCount }}</strong> client(s) in this company have no salesperson yet.
                </p>
            </div>
            <form method="GET" action="{{ route('sales.clients.assign') }}" class="d-flex" style="gap:8px;">
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Name, number, phone or email" style="min-width:240px;">
                <select name="salesperson" class="form-control" style="width:200px;">
                    <option value="">All clients</option>
                    <option value="none" @selected($selectedSalesperson === 'none')>Unassigned only</option>
                    @foreach($salespeople as $person)
                        <option value="{{ $person->id }}" @selected((string) $selectedSalesperson === (string) $person->id)>
                            {{ $person->name }}
                        </option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">Filter</button>
            </form>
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

        @if($salespeople->isEmpty())
            <div class="alert alert-warning">
                There is no user with the <strong>salesperson</strong> role in this company yet.
                Create one under Staffs before assigning clients.
            </div>
        @endif

        <form method="POST" action="{{ route('sales.clients.assign.store') }}" id="assignForm">
            @csrf

            <div class="card">
                <div class="card-body">
                    <div class="row align-items-end mb-3" style="gap:12px;">
                        <div class="col-md-4">
                            <label class="form-label">Salesperson <span class="text-danger">*</span></label>
                            <select name="salesperson_id" class="form-control" required>
                                <option value="">Choose salesperson…</option>
                                @foreach($salespeople as $person)
                                    <option value="{{ $person->id }}">{{ $person->name }} — {{ $person->email }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Also set ranking to (optional)</label>
                            <select name="ranking" class="form-control">
                                <option value="">Leave ranking unchanged</option>
                                @foreach($rankings as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary" id="assignButton"
                                    @if($salespeople->isEmpty()) disabled @endif>
                                Assign selected clients
                            </button>
                            <span class="ms-2" id="selectedCount">0 selected</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-borderless table-hover">
                            <thead>
                                <tr>
                                    <th style="width:36px;">
                                        <input type="checkbox" id="selectAll">
                                    </th>
                                    <th>Client</th>
                                    <th>Contact</th>
                                    <th>Salesperson</th>
                                    <th class="text-center">Ranking</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customers as $customer)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="row-check" name="customer_ids[]"
                                                   value="{{ $customer->id }}">
                                        </td>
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
                                        <td>
                                            @if($customer->salesperson)
                                                {{ $customer->salesperson->name }}
                                            @else
                                                <span class="badge light badge-secondary">Unassigned</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge light badge-{{ $colours[$customer->ranking] ?? 'secondary' }}">
                                                {{ $rankings[$customer->ranking] ?? 'Dormant' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">No clients match this filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $customers->links() }}
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var all = document.getElementById('selectAll');
            var rows = document.querySelectorAll('.row-check');
            var counter = document.getElementById('selectedCount');

            function refresh() {
                var n = document.querySelectorAll('.row-check:checked').length;
                if (counter) {
                    counter.textContent = n + ' selected';
                }
                if (all) {
                    all.checked = n > 0 && n === rows.length;
                }
            }

            if (all) {
                all.addEventListener('change', function () {
                    rows.forEach(function (box) { box.checked = all.checked; });
                    refresh();
                });
            }

            rows.forEach(function (box) { box.addEventListener('change', refresh); });
            refresh();
        })();
    </script>
@endpush
