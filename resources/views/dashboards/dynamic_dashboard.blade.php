@extends('layouts._master')
@section('content')
    <!-- row -->
    <div class="container-fluid">
        <div class="form-head d-flex align-items-center mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Welcome {{ auth()->user()->name }} <span
                        class="badge light badge-info">{{ auth()->user()->role_name }}</span></h2>
                <p class="mb-0" id="date_time"></p>
                
                <p class="mb-0" id="date_time"></p>
            </div>
            <div class="date">
                <p class="mb-1">Show by date</p>
                <input name="datepicker" class="datepicker-default form-control" placeholder="choose date" id="datepicker"
                    style="background-color: #0061f2 !important; color: #fff !important;" />
            </div>

        </div>



        {{-- Dashboard card: for a salesperson these are his four client-ranking buckets
             instead of the company-wide counters. --}}
        @if(!auth()->user()->hasRole('salesperson'))
        <div class="row">
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <div class="media align-items-center">
                            <div class="media-body mr-3">
                                <h2 class="fs-34 text-black font-w600">{{$total_customer}}</h2>
                                <span>Total Customers</span>
                            </div>
                            <i class="fa fa-user text-primary" style="font-size:40px;"></i>
                        </div>
                    </div>
                    <div class="progress  rounded-0" style="height:4px;">
                        <div class="progress-bar rounded-0 bg-secondary progress-animated" style="width: 100%; height:4px;"
                            role="progressbar">
                            <span class="sr-only">100% Complete</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3  col-sm-6">
                <a href="#">
                    <div class="card">
                        <div class="card-body">
                            <div class="media align-items-center">
                                <div class="media-body mr-3">
                                <h2 class="fs-34 text-black font-w600">{{$total_categories}}</h2>
                                    <span>Total Categories</span>
                                </div>
                                <i class="fa fa-th-list text-primary" style="font-size:40px;"></i>
                            </div>
                        </div>
                        <div class="progress  rounded-0" style="height:4px;">
                            <div class="progress-bar rounded-0 bg-primary progress-animated" style="width:100%; height:4px;"
                                role="progressbar">
                                <span class="sr-only">100% Complete</span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="#">
                    <div class="card">
                        <div class="card-body">
                            <div class="media align-items-center">
                                <div class="media-body mr-3">
                                    <h2 class="fs-34 text-black font-w600">{{$messentsent}} / {{$messageLimit}}</h2>
                                    <span>Total Messages Sent / Assigned</span>
                                </div>
                                <i class="fa fa-comments text-primary" style="font-size:40px;"></i>
                            </div>
                        </div>
                        <div class="progress rounded-0" style="height:4px;">
                            <div class="progress-bar rounded-0 bg-secondary progress-animated" 
                                 style="width: {{ $messageLimit > 0 ? ($messentsent / $messageLimit) * 100 : 0 }}%; height:4px;" 
                                 role="progressbar">
                                <span class="sr-only">{{ $messageLimit > 0 ? round(($messentsent / $messageLimit) * 100) : 0 }}% Complete</span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            
            
            <div class="col-xl-3  col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <div class="media align-items-center">
                            <div class="media-body mr-3">
                                <h2 class="fs-34 text-black font-w600">{{$messagefailed}}</h2>
                                <span>Total Message Fail</span>
                            </div>
                            <i class="fa-solid fa-exclamation-circle text-primary" style="font-size:40px;"></i>
                        </div>
                    </div>
                    <div class="progress  rounded-0" style="height:4px;">
                        <div class="progress-bar rounded-0 bg-secondary progress-animated" style="width: 100%; height:4px;"
                            role="progressbar">
                            <span class="sr-only">1000% Complete</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
            <div class="row">
                @foreach(\App\Models\Customer::RANKINGS as $levelKey => $levelLabel)
                    <div class="col-xl-3 col-sm-6">
                        <a href="{{ route('sales.client.ranking.' . $levelKey) }}">
                            <div class="card">
                                <div class="card-body">
                                    <div class="media align-items-center">
                                        <div class="media-body mr-3">
                                            <h2 class="fs-34 text-black font-w600">{{ $myRankingCounts[$levelKey] ?? 0 }}</h2>
                                            <span>{{ $levelLabel }} clients</span>
                                        </div>
                                        <i class="fa fa-users text-{{ \App\Models\Customer::RANKING_COLOURS[$levelKey] }}"
                                           style="font-size:40px;"></i>
                                    </div>
                                </div>
                                <div class="progress rounded-0" style="height:4px;">
                                    <div class="progress-bar rounded-0 bg-{{ \App\Models\Customer::RANKING_COLOURS[$levelKey] }} progress-animated"
                                         style="width:100%; height:4px;" role="progressbar"></div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="row">
            <div class="col-12">
                <div class="row">
                    <div class="col-xl-4 col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Invoice Status</h4>
                            </div>
                            <div class="card-body">
                                <canvas id="invoicePieChart" width="150" height="150"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-8 col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Top 5 Customers by Loads</h4>
                            </div>
                            <div class="card-body">
                                <canvas id="topCustomersBarChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sales manager: the team for the chosen month. --}}
        @if(isset($teamTop))
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="card-title mb-1">Sales team performance</h4>
                                <p class="mb-0">{{ $teamMonth->format('F Y') }}</p>
                            </div>
                            <form method="GET" action="{{ route('home') }}" class="d-flex" style="gap:8px;">
                                <input type="month" name="month" class="form-control"
                                       value="{{ request('month', $teamMonth->format('Y-m')) }}" style="width:180px;">
                                <button type="submit" class="btn btn-primary">Show</button>
                            </form>
                        </div>
                        <div class="card-body">
                            @if($teamHasNone)
                                <div class="alert alert-warning mb-0">
                                    No user holds the <strong>salesperson</strong> role in this company yet.
                                </div>
                            @else
                                <h5 class="mb-2">Top 5 salespersons</h5>
                                <div class="table-responsive mb-4">
                                    <table class="table table-borderless table-hover">
                                        <thead>
                                            <tr>
                                                <th>Salesperson</th>
                                                <th class="text-center">New clients</th>
                                                <th class="text-center">Orders closed</th>
                                                <th class="text-center">CBM</th>
                                                <th class="text-center">KG</th>
                                                <th class="text-center">Portfolio</th>
                                                <th class="text-right">Invoiced value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($teamTop as $row)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $row['name'] }}</strong>
                                                        <br><small class="text-muted">{{ $row['email'] }}</small>
                                                    </td>
                                                    <td class="text-center">{{ $row['new_clients'] }}</td>
                                                    <td class="text-center">{{ $row['orders'] }}</td>
                                                    <td class="text-center">{{ number_format($row['cbm'], 2) }}</td>
                                                    <td class="text-center">{{ number_format($row['kg'], 2) }}</td>
                                                    <td class="text-center">{{ $row['portfolio'] }}</td>
                                                    <td class="text-right">{{ number_format($row['amount'], 2) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="7" class="text-center py-3">No sales activity recorded this month.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <h5 class="mb-2">Salespersons who need support</h5>
                                <div class="table-responsive">
                                    <table class="table table-borderless table-hover">
                                        <thead>
                                            <tr>
                                                <th>Salesperson</th>
                                                <th class="text-center">New clients</th>
                                                <th class="text-center">Orders closed</th>
                                                <th class="text-center">CBM</th>
                                                <th class="text-center">KG</th>
                                                <th class="text-center">Portfolio</th>
                                                <th class="text-right">Invoiced value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($teamLow as $row)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $row['name'] }}</strong>
                                                        <br><small class="text-muted">{{ $row['email'] }}</small>
                                                    </td>
                                                    <td class="text-center">{{ $row['new_clients'] }}</td>
                                                    <td class="text-center">{{ $row['orders'] }}</td>
                                                    <td class="text-center">{{ number_format($row['cbm'], 2) }}</td>
                                                    <td class="text-center">{{ number_format($row['kg'], 2) }}</td>
                                                    <td class="text-center">{{ $row['portfolio'] }}</td>
                                                    <td class="text-right">{{ number_format($row['amount'], 2) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="7" class="text-center py-3">
                                                    Every salesperson is already in the top table.
                                                </td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Salesperson: his own portfolio. Two tables, exactly what the Client Ranking
             screen promises: the best buyers and the ones that need attention. --}}
        @if(isset($myTopClients))
            <div class="row">
                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">Top 5 Customers</h4>
                            <span class="badge light badge-success">{{ $myPortfolioSize }} in my portfolio</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-borderless table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Client</th>
                                            <th class="text-center">Orders</th>
                                            <th class="text-center">Last order</th>
                                            <th class="text-center">Ranking</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($myTopClients as $client)
                                            <tr>
                                                <td>{{ trim($client->customer_firstname . ' ' . $client->customer_lastname) }}</td>
                                                <td class="text-center">{{ $client->invoices_count }}</td>
                                                <td class="text-center">
                                                    {{ $client->invoices_max_created_at
                                                        ? \Carbon\Carbon::parse($client->invoices_max_created_at)->format('d M Y')
                                                        : '—' }}
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge light badge-{{ \App\Models\Customer::RANKING_COLOURS[$client->ranking] ?? 'secondary' }}">
                                                        {{ \App\Models\Customer::rankingLabel($client->ranking) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center py-3">No clients assigned to you yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <a href="{{ route('sales.client.ranking') }}" class="btn btn-sm btn-light mt-2">Open Client Ranking</a>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">Low Customers (need follow-up)</h4>
                            <a href="{{ route('sales.client.ranking.dormant') }}" class="btn btn-sm btn-outline-secondary">Dormant list</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-borderless table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Client</th>
                                            <th class="text-center">Orders</th>
                                            <th class="text-center">Last order</th>
                                            <th class="text-center">Ranking</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($myLowClients as $client)
                                            <tr>
                                                <td>{{ trim($client->customer_firstname . ' ' . $client->customer_lastname) }}</td>
                                                <td class="text-center">{{ $client->invoices_count }}</td>
                                                <td class="text-center">
                                                    {{ $client->invoices_max_created_at
                                                        ? \Carbon\Carbon::parse($client->invoices_max_created_at)->format('d M Y')
                                                        : 'Never' }}
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge light badge-{{ \App\Models\Customer::RANKING_COLOURS[$client->ranking] ?? 'secondary' }}">
                                                        {{ \App\Models\Customer::rankingLabel($client->ranking) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center py-3">Nobody is sitting in Low or Dormant. Good.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.0/chart.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                console.log('Pending Invoices:', {{ $pendingInvoices }});
                console.log('Full Paid Invoices:', {{ $fullPaidInvoices }});
                console.log('Partial Paid Invoices:', {{ $partialPaidInvoices }});

                var ctx = document.getElementById('invoicePieChart').getContext('2d');
                var invoicePieChart = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: ['Pending Invoices', 'Full Paid Invoices', 'Partial Paid Invoices'],
                        datasets: [{
                            data: [{{ $pendingInvoices }}, {{ $fullPaidInvoices }},
                                {{ $partialPaidInvoices }}
                            ],
                            backgroundColor: ['rgba(255, 99, 132, 0.6)', 'rgba(75, 192, 192, 0.6)',
                                'rgba(255, 206, 86, 0.6)'
                            ],
                            borderColor: ['rgba(255, 99, 132, 1)', 'rgba(75, 192, 192, 1)',
                                'rgba(255, 206, 86, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                enabled: true
                            }
                        }
                    }
                });
            });

            document.addEventListener('DOMContentLoaded', function() {
                var ctx = document.getElementById('topCustomersBarChart').getContext('2d');
                var customerNames = @json($topCustomers->pluck('customer_firstname'));
                var loadCounts = @json($topCustomers->pluck('loadpackages_count'));

                var topCustomersBarChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: customerNames,
                        datasets: [{
                            label: 'Number of Loads',
                            data: loadCounts,
                            backgroundColor: 'rgba(54, 162, 235, 0.6)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Loads'
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Customers'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                enabled: true
                            }
                        }
                    }
                });
            });

            document.addEventListener('DOMContentLoaded', function() {
                var ctx = document.getElementById('customersPerMonthLineChart').getContext('2d');
                var customersPerMonth = @json($customersPerMonth);
                var labels = customersPerMonth.map(function(item) {
                    return new Date(item.year, item.month - 1).toLocaleString('default', {
                        month: 'long',
                        year: 'numeric'
                    });
                });
                var data = customersPerMonth.map(function(item) {
                    return item.customer_count;
                });

                var customersPerMonthLineChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Number of Customers',
                            data: data,
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Customers'
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Month'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            },
                            tooltip: {
                                enabled: true
                            }
                        }
                    }
                });
            });

          
        </script>
    @endpush






    @push('page_js')
        <!-- Apex Chart -->
        <script src="{{ asset('assets/vendor/chartist/js/chartist.min.js') }}"></script>
        <script src="{{ asset('assets/vendor/chartist-plugin-tooltips/js/chartist-plugin-tooltip.min.js') }}"></script>
        <script src="{{ asset('assets/vendor/jquery-sparkline/jquery.sparkline.min.js') }}"></script>
        <script src="{{ asset('assets/js/plugins-init/sparkline-init.js') }}"></script>
        <script src="{{ asset('assets/vendor/peity/jquery.peity.min.js') }}"></script>
        <script src="{{ asset('assets/js/plugins-init/piety-init.js') }}"></script>
        <script src="{{ asset('vendor/chart-js/chart.bundle.min.js') }}"></script>
        <script src="{{ asset('assets/js/plugins-init/widgets-script-init.js') }}"></script>
    @endpush
@endsection
