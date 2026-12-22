<x-userdashboard-layout :pageTitle="$pageTitle" :pageDescription="$pageDescription" :pageScript="$pageScript">
    <div class="row">
        <div class="col-md-12 col-xl-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.users.add') }}" id="userForm" method="POST"
                        enctype="multipart/form-data">
                        @csrf

                        @if (session()->has('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif
                        <div class="form-group row">
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label for="name" class="form-label custom-form-label">Name</label>
                                    <input class="form-control" id="name" name="name" type="text"
                                        value="{{ old('name') }}" placeholder="Enter Your Name">
                                    <span class="text-danger" id="error-name" role="alert">
                                        <strong>{{ $errors->first('name') }}</strong>
                                    </span>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label for="role" class="form-label custom-form-label">Role</label>
                                    <select class="form-control" id="role" name="role">
                                        <option value="" selected>Select Role</option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->name }}" data-role-name="{{ $role->name }}"
                                                {{ old('role') == $role->name ? 'selected' : '' }}>
                                                {{ $role->display_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="text-danger" id="error-role" role="alert">
                                        <strong>{{ $errors->first('role') }}</strong>
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-6" id="branch_name_div">
                                <div class="form-group">
                                    <label for="branch_name" class="form-label custom-form-label">Branch Name</label>
                                    <select class="form-control" id="branch_name" name="branch_name">
                                        <option value="" selected>Select Branch Name</option>
                                        @foreach ($branchNames as $branchName)
                                            <option value="{{ $branchName }}" {{ old('branch_name') == $branchName ? 'selected' : '' }}>
                                                {{ $branchName }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="text-danger" id="error-branch_name" role="alert">
                                        <strong>{{ $errors->first('branch_name') }}</strong>
                                    </span>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label for="email" class="form-label custom-form-label">Email Id</label>
                                    <input class="form-control" id="email" name="email" type="email"
                                        value="{{ old('email') }}" placeholder="Enter Email Id">
                                    <span class="text-danger" id="error-email" role="alert">
                                        <strong>{{ $errors->first('email') }}</strong>
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label for="phone_number" class="form-label custom-form-label">Phone Number</label>
                                    <input class="form-control" id="phone_number" name="phone_number" type="text"
                                        value="{{ old('phone_number') }}" placeholder="Enter Your Number">
                                    <span class="text-danger" id="error-phone_number" role="alert">
                                        <strong>{{ $errors->first('phone_number') }}</strong>
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label for="password" class="form-label custom-form-label">Create Password</label>
                                    <input class="form-control" id="password" name="password" type="password"
                                        placeholder="Enter Your Password">
                                    <span class="text-danger" id="error-password" role="alert">
                                        <strong>{{ $errors->first('password') }}</strong>
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label for="password_confirmation" class="form-label custom-form-label">Confirm
                                        Password</label>
                                    <input class="form-control" id="password_confirmation" name="password_confirmation"
                                        type="password" placeholder="Confirm Password">
                                    <span class="text-danger" id="error-password_confirmation" role="alert">
                                        <strong>{{ $errors->first('password_confirmation') }}</strong>
                                    </span>
                                </div>
                            </div>

                            <div class="col-lg-6" id="product-type-wrapper">
                                <div class="form-group">
                                    <label for="select_product_type" class="form-label custom-form-label">Product
                                        Type</label>
                                    {{-- {{ print_r($users) }} --}}
                                    <select class="form-control"
                                        name="product_type">
                                        <option value="" selected>Select Product Type</option>

                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}"
                                                {{ old('product_type') == $product->id ? 'selected' : '' }}>
                                                {{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                    <span class="text-danger" id="error-product_type" role="alert">
                                        <strong>{{ $errors->first('product_type') }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group row">
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <button class="custom-btn-blk">Save Profile</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    {{-- User list --}}

    <div class="row" id="user-list">
        <!-- [ sample-page ] start -->
        <div class="col-md-12 col-xl-12">
            <div class="card">
                <div class="card-body">
                    <div class="form-group row">
                        <div class="col-lg-12">
                            <div class="col-md-12 col-xl-12">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2">
                                    <h4 class="mb-0">User List</h4>
                                    <a href="{{ route('admin.users.export', request()->only(['search', 'role', 'status'])) }}" class="btn btn-primary btn-sm"><i class="fa fa-download"></i> Export CSV</a>
                                </div>
                                <form method="GET" action="{{ route('admin.users.index') }}#user-list" class="row g-2 align-items-center mb-3">
                                    <div class="col-md-4 col-lg-4">
                                        <input type="text" name="search" class="form-control form-control-sm"
                                            value="{{ request('search') }}"
                                            placeholder="Search by name, email, phone, role...">
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <select name="role" class="form-select form-select-sm">
                                            <option value="">All Roles</option>
                                            @foreach ($allRoles as $filterRole)
                                                <option value="{{ $filterRole->name }}" {{ request('role') === $filterRole->name ? 'selected' : '' }}>
                                                    {{ $filterRole->display_name ?? ucfirst($filterRole->name) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-lg-2">
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="">All Statuses</option>
                                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fa fa-search me-1"></i> Search
                                        </button>
                                        @if(request()->filled('search') || request()->filled('role') || request()->filled('status'))
                                            <a href="{{ route('admin.users.index') }}#user-list" class="btn btn-outline-secondary btn-sm ms-1">
                                                Reset
                                            </a>
                                        @endif
                                    </div>
                                </form>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>S. No.</th>
                                                <th>Name</th>
                                                <th>Role</th>
                                                <th>Email</th>
                                                <th>Phone</th>
                                                <th>Product Type</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>


                                            @forelse ($users as $key => $user)
                                                <tr>
                                                    <td>{{ ($users->firstItem() ?? 1) + $key }}</td>
                                                    <td>{{ $user->name }}</td>
                                                    <td> {{ $user->roles->pluck('display_name')->implode(', ') }}</td>
                                                    <td>{{ $user->email }}</td>
                                                    <td>{{ $user->phone_number }}</td>
                                                    @php
                                                        $productIds = explode(
                                                            ',',
                                                            \App\Models\UserProduct::where('user_id', $user->id)->value(
                                                                'product_id',
                                                            ),
                                                        );
                                                        $productName = \App\Models\Product::whereIn('id', $productIds)
                                                            ->pluck('name')
                                                            ->implode(', ');
                                                    @endphp

                                                    <td>{{ $productName }}</td>
                                                    <td>
                                                        @if ($user->status === 'active')
                                                            <span class="badge bg-success">Active</span>
                                                        @else
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <a href="javascript:void(0)" class="pending-icon-red"
                                                            data-bs-toggle="modal" data-bs-target="#userEditModal"
                                                            data-id="{{ $user->id }}"><i
                                                                class="fa fa-pencil"></i> &nbsp;Edit</a>


                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center py-4 text-muted">
                                                        @if(request()->filled('search') || request()->filled('role') || request()->filled('status'))
                                                            No users matched your search criteria.
                                                            <a href="{{ route('admin.users.index') }}#user-list" class="ms-1">Clear filters</a>
                                                        @else
                                                            No users found.
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforelse



                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-3">
                                    {{ $users->links() }}
                                </div>

                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>


    <div class="modal fade" id="userEditModal" tabindex="-1" aria-labelledby="userEditModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header paoc-popup-mheading">
                    <h5 class="modal-title" id="userEditModalLabel">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="userEditModalBody">

                </div>
            </div>
        </div>
    </div>

</x-userdashboard-layout>
