<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BranchEmail;
use App\Models\WarrantyRegistrationNew;
use App\Models\ProductDetail;
use App\Models\ProductType;
use App\Helpers\SMSHelper;
use App\Helpers\MailHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BranchWarrantyNewController extends Controller
{
    /**
     * Branch admin dashboard — scoped to the branch's cities/states.
     */
    public function branchDashboard()
    {
        $branchEmail = Auth::user()->email;
        $cities      = BranchEmail::where('commercial_email', $branchEmail)->pluck('city')->toArray();
        $states      = BranchEmail::where('commercial_email', $branchEmail)->pluck('state')->toArray();
        $branchName  = BranchEmail::where('commercial_email', $branchEmail)->value('branch_name') ?? 'Your Branch';

        // Wrap city/state in a grouped closure so status filters AND correctly
        $baseQuery = fn() => WarrantyRegistrationNew::where(function ($q) use ($cities, $states) {
            $q->whereIn('dealer_city', $cities)->orWhereIn('dealer_state', $states);
        });

        $total    = $baseQuery()->count();
        $pending  = $baseQuery()->where('status', 'pending')->count();
        $approved = $baseQuery()->where('status', 'approved')->count();
        $rejected = $baseQuery()->where('status', 'rejected')->count();
        $modify   = $baseQuery()->where('status', 'modify')->count();

        // Recent 6 for the table
        $recentWarranties = WarrantyRegistrationNew::with(['user', 'productDetails', 'productDetails.productType'])
            ->where(function ($q) use ($cities, $states) {
                $q->whereIn('dealer_city', $cities)->orWhereIn('dealer_state', $states);
            })
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        return view('dashboard.branch', compact(
            'total', 'pending', 'approved', 'rejected', 'modify',
            'recentWarranties', 'branchName', 'cities', 'states'
        ));
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');

        $query = WarrantyRegistrationNew::with(['user', 'productDetails', 'productDetails.productType', 'productDetails.productTypeVariant'])
            ->select('warranty_registrations_new.*');

        if (!$isAdmin) {
            // Get branch admin's cities and states
            $branchEmail = $user->email;
            $cities = BranchEmail::where('commercial_email', $branchEmail)->pluck('city')->toArray();
            $states = BranchEmail::where('commercial_email', $branchEmail)->pluck('state')->toArray();

            $query->where(function ($q) use ($cities, $states) {
                $q->whereIn('dealer_city', $cities)
                  ->orWhereIn('dealer_state', $states);
            })->addSelect([
                'latest_in_group' => DB::table('warranty_registrations_new as wr_inner')
                    ->selectRaw('max(created_at)')
                    ->whereColumn('wr_inner.invoice_number', 'warranty_registrations_new.invoice_number')
                    ->whereColumn('wr_inner.invoice_date', 'warranty_registrations_new.invoice_date')
                    ->whereColumn('wr_inner.dealer_state', 'warranty_registrations_new.dealer_state')
                    ->where(function ($q) use ($cities, $states) {
                        $q->whereIn('dealer_city', $cities)
                          ->orWhereIn('dealer_state', $states);
                    }),
                'invoice_group_count' => DB::table('warranty_registrations_new as wr_inner')
                    ->selectRaw('count(*)')
                    ->whereColumn('wr_inner.invoice_number', 'warranty_registrations_new.invoice_number')
                    ->whereColumn('wr_inner.invoice_date', 'warranty_registrations_new.invoice_date')
                    ->whereColumn('wr_inner.dealer_state', 'warranty_registrations_new.dealer_state')
                    ->where(function ($q) use ($cities, $states) {
                        $q->whereIn('dealer_city', $cities)
                          ->orWhereIn('dealer_state', $states);
                    })
            ]);
        } else {
            $query->addSelect([
                'latest_in_group' => DB::table('warranty_registrations_new as wr_inner')
                    ->selectRaw('max(created_at)')
                    ->whereColumn('wr_inner.invoice_number', 'warranty_registrations_new.invoice_number')
                    ->whereColumn('wr_inner.invoice_date', 'warranty_registrations_new.invoice_date')
                    ->whereColumn('wr_inner.dealer_state', 'warranty_registrations_new.dealer_state'),
                'invoice_group_count' => DB::table('warranty_registrations_new as wr_inner')
                    ->selectRaw('count(*)')
                    ->whereColumn('wr_inner.invoice_number', 'warranty_registrations_new.invoice_number')
                    ->whereColumn('wr_inner.invoice_date', 'warranty_registrations_new.invoice_date')
                    ->whereColumn('wr_inner.dealer_state', 'warranty_registrations_new.dealer_state')
            ]);
        }

        $this->applyWarrantyFilters($query, $request);

        $warranties = $query->orderBy('latest_in_group', 'desc')
            ->orderBy('invoice_number', 'asc')
            ->orderBy('invoice_date', 'asc')
            ->orderBy('dealer_state', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.branch.warranty.new.index', [
            'pageTitle' => 'Branch Warranty Management',
            'pageDescription' => 'Manage new warranties for your branch',
            'warranties' => $warranties
        ]);
    }

    /**
     * Apply search and status filters to the warranty query.
     */
    private function applyWarrantyFilters($query, Request $request): void
    {
        $search = trim((string) $request->input('search', ''));
        $status = trim((string) $request->input('status', ''));

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like, $search) {
                if (ctype_digit($search)) {
                    $q->orWhere('warranty_registrations_new.id', (int) $search);
                }
                $q->orWhere('warranty_registrations_new.invoice_number', 'like', $like)
                  ->orWhere('warranty_registrations_new.dealer_name', 'like', $like)
                  ->orWhere('warranty_registrations_new.dealer_city', 'like', $like)
                  ->orWhere('warranty_registrations_new.dealer_state', 'like', $like)
                  ->orWhereHas('user', function ($uq) use ($like) {
                      $uq->where('name', 'like', $like)
                         ->orWhere('email', 'like', $like)
                         ->orWhere('phone_number', 'like', $like);
                  })
                  ->orWhereHas('productDetails', function ($pq) use ($like) {
                      $pq->where('serial_number', 'like', $like)
                         ->orWhere('variant', 'like', $like)
                         ->orWhere('product_name_design', 'like', $like)
                         ->orWhereHas('productType', function ($ptq) use ($like) {
                             $ptq->where('name', 'like', $like);
                         });
                  });
            });
        }

        if (in_array($status, ['pending', 'approved', 'modify', 'rejected'], true)) {
            $query->where('warranty_registrations_new.status', $status);
        }
    }

    /**
     * Export branch warranties to CSV.
     */
    public function exportCsv(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');

        $query = WarrantyRegistrationNew::with(['user', 'productDetails', 'productDetails.productType', 'productDetails.productTypeVariant'])
            ->orderBy('created_at', 'desc');

        if (!$isAdmin) {
            // Get branch admin's cities and states
            $branchEmail = $user->email;
            $cities = BranchEmail::where('commercial_email', $branchEmail)->pluck('city')->toArray();
            $states = BranchEmail::where('commercial_email', $branchEmail)->pluck('state')->toArray();

            $query->where(function ($q) use ($cities, $states) {
                $q->whereIn('dealer_city', $cities)
                  ->orWhereIn('dealer_state', $states);
            });
        }

        $this->applyWarrantyFilters($query, $request);

        $warranties = $query->get();

        $filename = "warranties_export_" . date('Y-m-d_H-i-s') . ".csv";

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'S. No.', 
            'Warranty ID', 
            'Customer Name', 
            'Customer Phone', 
            'Customer Email', 
            'Dealer Name', 
            'Dealer City', 
            'Dealer State', 
            'Invoice Number', 
            'Invoice Date', 
            'Product Type', 
            'Variant', 
            'Serial Number', 
            'No of Boxes', 
            'Quantity', 
            'Area (Sq Ft)', 
            'Total Quantity', 
            'Product Status', 
            'Admin Remarks', 
            'Overall Status',
            'Created At'
        ];

        $callback = function() use($warranties, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            $sNo = 1;
            foreach ($warranties as $warranty) {
                $overallStatus = ucfirst($warranty->overall_status);
                // If there are no products, write at least one row
                if ($warranty->productDetails->isEmpty()) {
                    $row = [
                        $sNo++,
                        $warranty->id,
                        $warranty->user->name ?? 'N/A',
                        $warranty->user->phone_number ?? 'N/A',
                        $warranty->user->email ?? 'N/A',
                        $warranty->dealer_name,
                        $warranty->dealer_city,
                        $warranty->dealer_state,
                        $warranty->invoice_number,
                        $warranty->invoice_date ? $warranty->invoice_date->format('Y-m-d') : 'N/A',
                        'N/A',
                        'N/A',
                        'N/A',
                        '0',
                        '0',
                        '0',
                        '0',
                        'N/A',
                        $warranty->admin_remarks ?? '',
                        $overallStatus,
                        $warranty->created_at ? $warranty->created_at->format('Y-m-d H:i:s') : '',
                    ];
                    fputcsv($file, $row);
                } else {
                    foreach ($warranty->productDetails as $detail) {
                        $row = [
                            $sNo++,
                            $warranty->id,
                            $warranty->user->name ?? 'N/A',
                            $warranty->user->phone_number ?? 'N/A',
                            $warranty->user->email ?? 'N/A',
                            $warranty->dealer_name,
                            $warranty->dealer_city,
                            $warranty->dealer_state,
                            $warranty->invoice_number,
                            $warranty->invoice_date ? $warranty->invoice_date->format('Y-m-d') : 'N/A',
                            $detail->productType->name ?? 'N/A',
                            $detail->variant ?? ($detail->productTypeVariant->name ?? 'N/A'),
                            $detail->serial_number ?? 'N/A',
                            $detail->no_of_boxes ?? '0',
                            $detail->quantity ?? '0',
                            $detail->area_sqft ?? '0',
                            $detail->total_quantity ?? '0',
                            ucfirst($detail->status),
                            $detail->admin_remarks ?? '',
                            $overallStatus,
                            $warranty->created_at ? $warranty->created_at->format('Y-m-d H:i:s') : '',
                        ];
                        fputcsv($file, $row);
                    }
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');

        $query = WarrantyRegistrationNew::with(['user', 'productDetails', 'productDetails.productType', 'productDetails.productTypeVariant'])
            ->where('id', $id);

        if (!$isAdmin) {
            $branchEmail = $user->email;
            $cities = BranchEmail::where('commercial_email', $branchEmail)->pluck('city')->toArray();
            $states = BranchEmail::where('commercial_email', $branchEmail)->pluck('state')->toArray();

            $query->where(function ($query) use ($cities, $states) {
                 $query->whereIn('dealer_city', $cities)
                      ->orWhereIn('dealer_state', $states);
            });
        }

        $warranty = $query->firstOrFail();

        $relatedWarranties = WarrantyRegistrationNew::where('invoice_number', $warranty->invoice_number)
            ->where('invoice_date', $warranty->invoice_date)
            ->where('dealer_state', $warranty->dealer_state)
            ->where('id', '!=', $warranty->id)
            ->get();

        return view('admin.branch.warranty.new.edit', [
            'pageTitle' => 'Process Warranty',
            'pageDescription' => 'Update status and remarks',
            'warranty' => $warranty,
            'relatedWarranties' => $relatedWarranties
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $warranty = WarrantyRegistrationNew::findOrFail($id);

        $request->validate([
             'products' => 'required|array',
             'products.*.id' => 'required|exists:product_details,id',
             'products.*.status' => 'required|in:pending,approved,modify,rejected',
             'products.*.admin_remarks' => [
                 'nullable',
                 'string',
                 'max:1000',
                 function ($attribute, $value, $fail) use ($request) {
                     preg_match('/products\.(\d+)\.admin_remarks/', $attribute, $matches);
                     $index = $matches[1] ?? null;

                     if ($index !== null) {
                         $status = $request->input("products.$index.status");
                         if (in_array($status, ['rejected', 'modify']) && empty($value)) {
                             $productId = $request->input("products.$index.id");
                             $productDetail = ProductDetail::find($productId);
                             $productName = $productDetail ? $productDetail->productType->name : "Product #".($index + 1);
                             $fail("Admin Remarks are required for $productName when status is " . ucfirst($status) . ".");
                         }
                     }
                 },
             ],
             'products.*.total_quantity' => [
                 'required',
                 'integer',
                 'min:1',
                 function ($attribute, $value, $fail) use ($request) {
                     // Extract index from attribute like products.0.total_quantity
                     preg_match('/products\.(\d+)\.total_quantity/', $attribute, $matches);
                     $index = $matches[1] ?? null;

                     if ($index !== null) {
                         $productId = $request->input("products.$index.id");
                         $productDetail = ProductDetail::find($productId);
                         if ($productDetail) {
                             $maxQty = $productDetail->quantity ?? $productDetail->no_of_boxes;
                             if ($value > $maxQty) {
                                 $fail("The Total Qty for {$productDetail->productType->name} cannot be greater than the original quantity ({$maxQty}).");
                             }
                         }
                     }
                 },
             ],
        ]);

        foreach ($request->products as $productData) {
            $productDetail = ProductDetail::where('warranty_registration_id', $warranty->id)
                ->where('id', $productData['id'])
                ->first();

            if ($productDetail) {
                // Only allow update if current status is NOT approved or rejected
                if (!in_array($productDetail->status, ['approved', 'rejected'])) {
                    $productDetail->update([
                        'status' => $productData['status'],
                        'admin_remarks' => $productData['admin_remarks'] ?? null,
                        'total_quantity' => $productData['total_quantity'] ?? $productDetail->total_quantity,
                    ]);
                }
            }
        }

        // Update main warranty status based on products
        // We can use the accessor logic or set it explicitly.
        // Typically, we might want to store it to avoid querying all products every time,
        // but the accessor `overall_status` is good for display.
        // However, if we need to filter by main status in DB, we should update the `status` column.

        $this->updateWarrantyStatus($warranty);

        // Send SMS Notification based on new status (DLT-approved templates)
        $user = $warranty->user;
        if ($user && $user->phone_number) {
            $status        = $warranty->status;
            $serialNumbers = $warranty->productDetails()->pluck('serial_number')->filter()->implode(', ');
            $requestId     = $serialNumbers ?: (string) $warranty->id;
            if ($status === 'approved') {
                SMSHelper::sendSMSApproved($user->phone_number, $requestId);
            } elseif ($status === 'modify') {
                SMSHelper::sendSMSModify($user->phone_number, $requestId);
            } elseif ($status === 'rejected') {
                SMSHelper::sendSMSRejected($user->phone_number, $requestId);
            }
        }

        // Send Email Notification based on new status
        if ($user && $user->email) {
            $status = $warranty->status;
            if ($status === 'approved') {
                MailHelper::sendMailApprovedCustomer($user->email);
            } elseif ($status === 'modify') {
                MailHelper::sendMailCustomerModifyRequired($user->email);
            } elseif ($status === 'rejected') {
                MailHelper::sendMailRejectedCustomer($user->email);
            }
        }

        return redirect()->route('branch.warranties.new.index')->with('success', 'Warranty updated successfully.');
    }

    private function updateWarrantyStatus($warranty) {
         $productStatuses = $warranty->productDetails()->pluck('status')->toArray();

         $status = 'pending';
         if (in_array('modify', $productStatuses)) {
             $status = 'modify';
         } elseif (in_array('pending', $productStatuses)) {
             $status = 'pending';
         } elseif (array_unique($productStatuses) === ['approved']) {
             $status = 'approved';
         } elseif (in_array('approved', $productStatuses)) {
             $status = 'approved';
         } elseif (in_array('rejected', $productStatuses)) {
             $status = 'rejected';
         }

         $warranty->update(['status' => $status]);
    }
}
