
@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Roles</h2>
                <p class="mb-1">Dashboard / <span><a class="text-primary" href="#">Roles List</a></span></p>
            </div>
            <div>
                <a href="{{ route('roles.create') }}" class="btn btn-primary me-3">+ Add Roles</a>
            </div>
        </div>
        <div class="row">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <div style="display: flex; justify-content: space-between;">
                            <h4 class="card-title">Roles List</h4>
                        </div>
                        <table id="companyInvoiceTable" class="table table-borderless table-hover">
                            <thead>
                                <tr>
                                    <th>
                                        s/n
                                    </th> 
                                    <th class="text-left">Role Name</th>
                                    <th class="text-left">Scope</th>   
                                    <th class="text-center">
                                        @lang('crud.common.actions')
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($roles as $role)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ strtoupper($role->name) ?? '-' }}</td>
                                        <td class="small">
                                            @if ($role->client_id === null)
                                                <span class="badge light badge-secondary">Platform default — read only</span>
                                            @else
                                                <span class="badge light badge-success">Your company</span>
                                            @endif
                                        </td>
                                        <td class="text-center" style="width: 180px;">
                                            @if (in_array($role->id, $editableIds ?? [], true))
                                                <div role="group" aria-label="Row Actions" class="btn-group">
                                                    <a href="{{ route('roles.edit', $role) }}">
                                                        <button type="button" class="btn btn-outline-success">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </a>
                                                    <form class="delete_form" action="{{ route('roles.destroy', $role) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger delete_button mx-2">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="text-center py-5" colspan="6">
                                            @lang('crud.common.no_items_found')
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const deleteButtons = document.querySelectorAll(".delete_button");

        deleteButtons.forEach(function(button) {
            button.addEventListener("click", function(e) {
                e.preventDefault();
                swal({
                    title: "Are you sure to delete?",
                    text: "You will not be able to recover deleted data !!",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#DD6B55",
                    confirmButtonText: "Yes, delete it !!",
                    cancelButtonText: "No, cancel it !!",
                    closeOnConfirm: false,
                    closeOnCancel: false
                }).then((result) => {
                    if (result.value) {
                        const form = button.closest(".delete_form");
                        form.submit();
                    } else {
                        swal("Cancelled", "Your data is safe", "success");
                    }
                });
            });
        });

        $(document).ready(function() {
            $('#companyInvoiceTable').DataTable({
                searching: true,
                paging: true,
                select: false,
                lengthChange: false,
            });
        });
    </script>
@endpush

@include('layouts.partials.datatable')
@include('layouts.partials.sweetalert')