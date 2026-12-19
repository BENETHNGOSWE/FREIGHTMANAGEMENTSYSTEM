@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Sales KPI Report</h2>
                <p class="mb-1">Dashboard / <span class="text-primary">Sales Reports</span> / KPI Report</p>
                <p class="mb-0">{{ $month->format('F Y') }} — ranking movement, orders, CBM and pay inputs.</p>
            </div>

            <form method="GET" action="{{ route('sales.kpi.index') }}" class="d-flex flex-wrap" style="gap:8px;">
                <input type="month" name="month" class="form-control" value="{{ $monthValue }}" style="width:160px;">
                <select name="salesperson" class="form-control" style="width:200px;">
                    <option value="">All salespeople</option>
                    @foreach($salespeople as $person)
                        <option value="{{ $person->id }}" @selected((string) $selectedSalesperson === (string) $person->id)>
                            {{ $person->name }}
                        </option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="0" name="target" class="form-control"
                       value="{{ $target ?: '' }}" placeholder="CBM target (optional)" style="width:200px;">
                <button class="btn btn-primary" type="submit">Show</button>
                <a class="btn btn-success"
                   href="{{ route('sales.kpi.export', ['month' => $monthValue, 'salesperson' => $selectedSalesperson, 'target' => $target ?: null]) }}">
                    <i class="fa fa-file-excel"></i> Download Excel
                </a>
            </form>
        </div>

        @if(empty($rows))
            <div class="alert alert-warning">
                No user holds the <strong>salesperson</strong> role in this company, so there is nothing to report.
            </div>
        @else
            <div class="row">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Salesperson</th>
                                        <th class="text-center">Assigned</th>
                                        <th class="text-center">New</th>
                                        <th class="text-center">Dormant → Low</th>
                                        <th class="text-center">Low → Medium</th>
                                        <th class="text-center">Medium → High</th>
                                        <th class="text-center">Moved up</th>
                                        <th class="text-center">Moved down</th>
                                        <th class="text-center">High still active</th>
                                        <th class="text-center">Not moved</th>
                                        <th class="text-center">Orders</th>
                                        <th class="text-center">CBM</th>
                                        <th class="text-center">KG</th>
                                        <th class="text-right">Invoiced</th>
                                        <th class="text-center">Improvement %</th>
                                        <th class="text-center">Orders/client %</th>
                                        <th class="text-center">CBM vs target %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $row)
                                        <tr>
                                            <td>
                                                <strong>{{ $row['name'] }}</strong>
                                                <br><small class="text-muted">{{ $row['email'] }}</small>
                                            </td>
                                            <td class="text-center">{{ $row['assigned'] }}</td>
                                            <td class="text-center">{{ $row['new_clients'] }}</td>
                                            <td class="text-center">{{ $row['dormant_to_low'] }}</td>
                                            <td class="text-center">{{ $row['low_to_medium'] }}</td>
                                            <td class="text-center">{{ $row['medium_to_high'] }}</td>
                                            <td class="text-center"><strong>{{ $row['moved_up'] }}</strong></td>
                                            <td class="text-center">{{ $row['moved_down'] }}</td>
                                            <td class="text-center">{{ $row['high_retained'] }}</td>
                                            <td class="text-center">{{ $row['not_moved'] }}</td>
                                            <td class="text-center">{{ $row['orders'] }}</td>
                                            <td class="text-center">{{ number_format($row['cbm'], 2) }}</td>
                                            <td class="text-center">{{ number_format($row['kg'], 2) }}</td>
                                            <td class="text-right">{{ number_format($row['invoiced'], 2) }}</td>
                                            <td class="text-center">{{ $row['improvement_pct'] }}%</td>
                                            <td class="text-center">{{ $row['orders_pct'] }}%</td>
                                            <td class="text-center">
                                                {{ $row['cbm_pct'] === null ? '—' : $row['cbm_pct'] . '%' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>TOTAL</td>
                                        <td class="text-center">{{ $totals['assigned'] }}</td>
                                        <td class="text-center">{{ $totals['new_clients'] }}</td>
                                        <td class="text-center">{{ $totals['dormant_to_low'] }}</td>
                                        <td class="text-center">{{ $totals['low_to_medium'] }}</td>
                                        <td class="text-center">{{ $totals['medium_to_high'] }}</td>
                                        <td class="text-center">{{ $totals['moved_up'] }}</td>
                                        <td class="text-center">{{ $totals['moved_down'] }}</td>
                                        <td class="text-center">{{ $totals['high_retained'] }}</td>
                                        <td class="text-center">{{ $totals['not_moved'] }}</td>
                                        <td class="text-center">{{ $totals['orders'] }}</td>
                                        <td class="text-center">{{ number_format($totals['cbm'], 2) }}</td>
                                        <td class="text-center">{{ number_format($totals['kg'], 2) }}</td>
                                        <td class="text-right">{{ number_format($totals['invoiced'], 2) }}</td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <p class="mb-0 mt-3 text-muted">
                            <strong>Commission to pay</strong> is an empty column in the Excel sheet on purpose —
                            you fill it after checking the CBM report. Ranking movement is counted from the
                            moment the history table started recording, so months before
                            {{ $month->copy()->startOfMonth()->format('M Y') }} will show zeros.
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
