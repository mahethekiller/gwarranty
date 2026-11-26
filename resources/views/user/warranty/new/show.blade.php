<x-userdashboard-layout :pageTitle="'Warranty Details'" :pageDescription="'View warranty registration details'">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Warranty Details</h5>
                        <div>
                            @if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'branch_admin']))
                                <a href="{{ route('branch.warranties.new.edit', $warranty->id) }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-edit me-1"></i> Process Warranty
                                </a>
                            @elseif($warranty->status === 'modify' || $warranty->overall_status === 'modify')
                                <a href="{{ route('user.warranty.new.edit', $warranty->id) }}"
                                   class="btn btn-warning btn-sm">
                                    <i class="fa fa-edit me-1"></i> Edit Warranty
                                </a>
                            @endif
                            @php
                                $backUrl = route('user.warranties.index');
                                if (auth()->check()) {
                                    if (auth()->user()->hasRole('admin')) {
                                        $backUrl = route('admin.dashboard');
                                    } elseif (auth()->user()->hasRole('branch_admin')) {
                                        $backUrl = route('branch.dashboard');
                                    }
                                }
                            @endphp
                            <a href="{{ $backUrl }}" class="btn btn-secondary btn-sm ms-1">
                                <i class="fa fa-arrow-left me-1"></i> Back
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Related Warranties Alert -->
                    @if($relatedWarranties->isNotEmpty())
                        <div class="alert alert-info border-primary mb-4 p-3 shadow-sm rounded-lg" style="background-color: #f0f7ff;">
                            <h6 class="alert-heading text-primary d-flex align-items-center mb-2">
                                <i class="fa fa-info-circle me-2 fs-5"></i>
                                <strong>Shared Invoice Detected</strong>
                            </h6>
                            @php
                                $accountText = (auth()->check() && auth()->user()->hasAnyRole(['admin', 'branch_admin', 'country_admin']))
                                    ? 'for this customer'
                                    : 'in your account';
                            @endphp
                            <p class="mb-2 text-dark">We found <strong>{{ $relatedWarranties->count() }}</strong> other registrations {{ $accountText }} with the same invoice details (Invoice #{{ $warranty->invoice_number }}, {{ $warranty->invoice_date?->format('d M Y') ?? 'N/A' }}, {{ $warranty->dealer_state }}).</p>
                            <div class="list-group list-group-flush rounded-3 border">
                                @foreach($relatedWarranties as $related)
                                    <a href="{{ route('user.warranty.show', $related->id) }}" class="list-group-item list-group-item-action py-2 bg-white">
                                        <div class="d-flex w-100 justify-content-between align-items-center">
                                            <div>
                                                <i class="fa fa-file-text-o me-2 text-secondary"></i>
                                                Registration #{{ $related->id }}
                                                <span class="text-muted ms-2 small">({{ $related->created_at->format('d M Y') }})</span>
                                            </div>
                                            <div>
                                                @if($related->overall_status === 'approved')
                                                    <span class="badge bg-success rounded-pill px-2 py-1">Approved</span>
                                                @elseif($related->overall_status === 'pending')
                                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Pending</span>
                                                @elseif($related->overall_status === 'rejected')
                                                    <span class="badge bg-danger rounded-pill px-2 py-1">Rejected</span>
                                                @elseif($related->overall_status === 'modify')
                                                    <span class="badge bg-primary rounded-pill px-2 py-1">Modify Required</span>
                                                @endif
                                                <i class="fa fa-chevron-right ms-2 text-muted small"></i>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <!-- Status Alert -->
                    @if($warranty->overall_status === 'modify')
                        <div class="alert alert-warning">
                            <h6><i class="fa fa-exclamation-triangle me-2"></i> Modification Required</h6>
                            <p class="mb-0">{{ $warranty->admin_remarks ?? 'Please update your warranty information as requested by the administrator.' }}</p>
                            <a href="{{ route('user.warranty.new.edit', $warranty->id) }}" class="btn btn-warning btn-sm mt-2">
                                <i class="fa fa-edit me-1"></i> Edit Now
                            </a>
                        </div>
                    @elseif($warranty->overall_status === 'approved')
                        <div class="alert alert-success">
                            <h6><i class="fa fa-check-circle me-2"></i> Warranty Approved</h6>
                            <p class="mb-0">Your warranty has been approved. You can download the certificate.</p>
                            @php
                                $approvedProduct = $warranty->productDetails->where('status', 'approved')->first();
                            @endphp
                            @if($approvedProduct)
                                <a href="{{ route('user.warranty.certificate.download', $approvedProduct->id) }}" class="btn btn-success btn-sm mt-2">
                                    <i class="fa fa-download me-1"></i> Download Certificate
                                </a>
                            @endif
                        </div>
                    @elseif($warranty->overall_status === 'rejected')
                        <div class="alert alert-danger">
                            <h6><i class="fa fa-times-circle me-2"></i> Warranty Rejected</h6>
                            <p class="mb-0">{{ $warranty->admin_remarks ?? 'Your warranty registration has been rejected.' }}</p>
                        </div>
                    @endif

                    <!-- Customer Information (Staff View) -->
                    @if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'branch_admin', 'country_admin']) && $warranty->user)
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="border-bottom pb-2">Customer Information</h6>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted">Customer Name</label>
                            <p class="form-control-plaintext fw-semibold">{{ $warranty->user->name ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted">Phone Number</label>
                            <p class="form-control-plaintext fw-semibold">{{ $warranty->user->phone_number ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted">Email</label>
                            <p class="form-control-plaintext fw-semibold">{{ $warranty->user->email ?? 'N/A' }}</p>
                        </div>
                    </div>
                    @endif

                    <!-- Dealer Information -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="border-bottom pb-2">Dealer Information</h6>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Dealer Name</label>
                            <p class="form-control-plaintext">{{ $warranty->dealer_name }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Dealer State</label>
                            <p class="form-control-plaintext">{{ $warranty->dealer_state }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Dealer City</label>
                            <p class="form-control-plaintext">{{ $warranty->dealer_city }}</p>
                        </div>
                    </div>

                    <!-- Invoice Information -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6 class="border-bottom pb-2">Invoice Information</h6>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Invoice Number</label>
                            <p class="form-control-plaintext">{{ $warranty->invoice_number }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Invoice Date</label>
                            <p class="form-control-plaintext">{{ $warranty->invoice_date ? $warranty->invoice_date->format('d M, Y') : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Invoice File</label>
                            <br>
                            <a href="{{ Storage::url($warranty->invoice_file_path) }}"
                               target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-download me-1"></i> View Invoice
                            </a>
                        </div>
                    </div>

                    <!-- Product Details -->
                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="border-bottom pb-2 mb-3">Product Details</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product Info</th>
                                            <th>No. of Boxes</th>
                                            <th>Quantity</th>
                                            <th>Area (Sq. Ft.)</th>
                                            <th>UoM</th>
                                            <th>Site Address</th>
                                            <th>Thickness</th>
                                            <th>Total Qty</th>
                                            <th>Status</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($warranty->productDetails as $index => $product)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <div class="fw-bold text-primary">{{ $product->productType->name }}</div>
                                                    @if ($product->serial_number)
                                                        <div class="small text-secondary"><strong>S/N:</strong> {{ $product->serial_number }}</div>
                                                    @endif
                                                    @php
                                                        $variantDisp = $product->variant ?: ($product->productTypeVariant->variant_name ?? '-');
                                                        $usageType = $product->productTypeVariant->usage_type ?? null;
                                                    @endphp
                                                    @if($variantDisp !== '-')
                                                        <div class="small text-success">
                                                            <strong>Variant:</strong> {{ $variantDisp }}
                                                            @if($usageType)
                                                                <span class="text-muted">({{ $usageType }})</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                    @if($product->product_name_design)
                                                        <div class="small text-info"><strong>Design:</strong> {{ $product->product_name_design }}</div>
                                                    @endif
                                                    @if($product->product_category)
                                                        <div class="small text-muted"><strong>Category:</strong> {{ $product->product_category }}</div>
                                                    @endif

                                                    @if($product->handover_certificate)
                                                        <div class="mt-1">
                                                            <a href="{{ Storage::url($product->handover_certificate) }}"
                                                               target="_blank" class="btn btn-xs btn-outline-info py-0 px-1" style="font-size: 0.7rem;">
                                                                <i class="fa fa-file-pdf me-1"></i> Handover Cert
                                                            </a>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>{{ $product->no_of_boxes ?? '-' }}</td>
                                                <td>{{ $product->quantity ?? '-' }} </td>
                                                <td>{{ $product->area_sqft ?? '-' }}</td>
                                                <td>{{ $product->uom ?? '-' }}</td>
                                                <td>
                                                    @if($product->site_address)
                                                        <small>{{ Str::limit($product->site_address, 30) }}</small>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>{{ $product->product_thickness ?? '-' }}</td>
                                                <td>
                                                    @if($product->total_quantity)
                                                        <strong>{{ $product->total_quantity }}</strong>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($product->status === 'approved')
                                                        <span class="badge bg-success">Approved</span>
                                                    @elseif($product->status === 'pending')
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    @elseif($product->status === 'rejected')
                                                        <span class="badge bg-danger">Rejected</span>
                                                    @elseif($product->status === 'modify')
                                                        <span class="badge bg-primary">Modify Required</span>
                                                    @else
                                                        <span class="badge bg-secondary">{{ ucfirst($product->status) }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($product->admin_remarks)
                                                        <small class="text-danger">{{ $product->admin_remarks }}</small>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h6 class="border-bottom pb-2">Timeline</h6>
                            <ul class="timeline">
                                <li class="timeline-item">
                                    <span class="timeline-date">{{ $warranty->created_at->format('d M Y, h:i A') }}</span>
                                    <span class="timeline-event">Warranty Registered</span>
                                </li>
                                @if($warranty->status === 'approved')
                                    <li class="timeline-item">
                                        <span class="timeline-date">{{ $warranty->updated_at->format('d M Y, h:i A') }}</span>
                                        <span class="timeline-event">Warranty Approved</span>
                                    </li>
                                @elseif($warranty->status === 'rejected')
                                    <li class="timeline-item">
                                        <span class="timeline-date">{{ $warranty->updated_at->format('d M Y, h:i A') }}</span>
                                        <span class="timeline-event">Warranty Rejected</span>
                                    </li>
                                @elseif($warranty->status === 'modify')
                                    <li class="timeline-item">
                                        <span class="timeline-date">{{ $warranty->updated_at->format('d M Y, h:i A') }}</span>
                                        <span class="timeline-event">Modification Requested</span>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .timeline {
            list-style: none;
            padding-left: 0;
        }
        .timeline-item {
            padding: 10px 0;
            border-left: 3px solid #007bff;
            padding-left: 20px;
            position: relative;
            margin-left: 10px;
        }
        .timeline-item:before {
            content: '';
            position: absolute;
            left: -8px;
            top: 15px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #007bff;
        }
        .timeline-date {
            font-weight: bold;
            color: #6c757d;
            display: block;
            font-size: 0.9rem;
        }
        .timeline-event {
            font-weight: 500;
            color: #495057;
        }
        .form-control-plaintext {
            min-height: 38px;
            padding: 6px 12px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        .btn-xs {
            padding: 1px 5px;
            font-size: 12px;
            line-height: 1.5;
            border-radius: 3px;
        }
    </style>
</x-userdashboard-layout>
