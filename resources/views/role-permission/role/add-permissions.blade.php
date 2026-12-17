@extends('layouts._master')

@section('content')
    <div class="container-fluid">
        <div class="form-head align-items-center d-flex mb-sm-4 mb-3">
            <div class="me-auto">
                <h2 class="text-black font-w600">Permissions — {{ $role->name }}</h2>
                <p class="mb-1">
                    Dashboard / <a class="text-primary" href="{{ url('roles') }}">Roles</a> / Give permissions
                </p>
            </div>
            <a href="{{ url('roles') }}" class="btn btn-outline-primary">Back</a>
        </div>

        <div class="row">
            <div class="card">
                <div class="card-body">
                    @if (session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ url('roles/' . $role->id . '/give-permissions') }}">
                        @csrf
                        @method('PUT')

                        @php
                            // group "list customers" / "view customers" ... by module
                            $grouped = $permissions->groupBy(function ($permission) {
                                return explode(' ', $permission->name)[1] ?? 'other';
                            })->sortKeys();
                        @endphp

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small">
                                {{ count($rolePermissions) }} of {{ $permissions->count() }} permissions selected
                            </span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="select-all-perms">Select all</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-all-perms">Clear</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-borderless align-middle">
                                <thead>
                                    <tr>
                                        <th style="min-width:200px">Module</th>
                                        <th class="text-center">Permissions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($grouped as $module => $modulePermissions)
                                        <tr>
                                            <td class="fw-semibold text-capitalize">{{ str_replace('_', ' ', $module) }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-3">
                                                    @foreach ($modulePermissions as $permission)
                                                        <label class="d-flex align-items-center gap-1 mb-0">
                                                            <input type="checkbox"
                                                                   name="permission[]"
                                                                   value="{{ $permission->id }}"
                                                                   class="form-check-input perm-checkbox"
                                                                   {{ in_array($permission->id, $rolePermissions, true) ? 'checked' : '' }}>
                                                            <span class="small">{{ $permission->name }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">No permissions found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ url('roles') }}" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save permissions</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        document.getElementById('select-all-perms')?.addEventListener('click', function () {
            document.querySelectorAll('.perm-checkbox').forEach(function (box) { box.checked = true; });
        });

        document.getElementById('clear-all-perms')?.addEventListener('click', function () {
            document.querySelectorAll('.perm-checkbox').forEach(function (box) { box.checked = false; });
        });
    </script>
@endpush
