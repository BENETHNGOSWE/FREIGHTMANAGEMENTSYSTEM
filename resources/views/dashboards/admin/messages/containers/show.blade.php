@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Container {{ $container->container_number }}</h2>
                <p class="mb-1">
                    <a href="{{ route('admin.message.container') }}" class="text-primary">Message by Container</a>
                    / <span class="text-primary">{{ $container->container_number }}</span>
                </p>
                <p class="mb-0">
                    {{ $customers->count() }} customer(s) with cargo in this container —
                    {{ $container->container_size }}, {{ $container->container_status }}
                </p>
            </div>
            <a href="{{ route('admin.message.container') }}" class="btn btn-light">Back</a>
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
                        <h4 class="card-title mb-0">Customers in this container</h4>
                        <span class="badge light badge-info">{{ $customers->count() }} recipients</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-borderless table-hover">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Phone</th>
                                        <th class="text-center">Loads</th>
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
                                            <td>{{ $customer->phone }}</td>
                                            <td class="text-center">{{ $perCustomer[$customer->id] ?? 0 }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center py-4">No cargo in this container yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Send the message</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.message.container.send', $container->id) }}">
                            @csrf

                            <div class="form-group">
                                <label for="message">Message</label>
                                <textarea name="message" id="message" rows="5" class="form-control"
                                          maxlength="480" required
                                          placeholder="Mzigo wako umefika...">{{ old('message') }}</textarea>
                                <small class="text-muted">
                                    Use <code>{{ '{{ customer_firstname }}' }}</code> to greet each customer by name.
                                </small>
                            </div>

                            <div class="alert alert-info py-2">
                                This goes to <strong>{{ $customers->count() }}</strong> customer(s) of
                                container {{ $container->container_number }}. Each send is logged in the
                                Message List with its delivery status.
                            </div>

                            <button type="submit" class="btn btn-primary"
                                    @if($customers->isEmpty()) disabled @endif>
                                Send to all {{ $customers->count() }}
                            </button>
                            <a href="{{ route('admin.message.index') }}" class="btn btn-light">Message List</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
