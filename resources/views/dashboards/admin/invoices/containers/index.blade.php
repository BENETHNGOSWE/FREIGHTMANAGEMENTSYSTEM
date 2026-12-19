@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Send Invoices by Container</h2>
                <p class="mb-1">Dashboard / Invoices / <span class="text-primary">By Container</span></p>
                <p class="mb-0">
                    Pick the container, and every customer whose cargo is inside it receives the figures
                    of his own invoice — the same figures the Final Invoice PDF prints.
                </p>
            </div>
            <div>
                <span class="badge light badge-info">
                    {{ $messageCount }} / {{ $messageLimit }} messages used
                </span>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>Container</th>
                                <th>Size</th>
                                <th>Status</th>
                                <th class="text-center">Invoices</th>
                                <th class="text-center">Customers</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($containers as $container)
                                @php $row = $counts[$container->id] ?? null; @endphp
                                <tr>
                                    <td><strong>{{ $container->container_number }}</strong></td>
                                    <td>{{ $container->container_size }}</td>
                                    <td>
                                        <span class="badge light badge-secondary">{{ $container->container_status }}</span>
                                    </td>
                                    <td class="text-center">{{ $row['invoices'] ?? 0 }}</td>
                                    <td class="text-center">{{ isset($row['customers']) ? count($row['customers']) : 0 }}</td>
                                    <td class="text-center">
                                        @if(($row['invoices'] ?? 0) > 0)
                                            <a href="{{ route('admin.invoice.container.show', $container->id) }}"
                                               class="btn btn-primary btn-sm">Open &amp; send</a>
                                        @else
                                            <span class="text-muted">No invoice yet</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        No container has been created for this company yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
