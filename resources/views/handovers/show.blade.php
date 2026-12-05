@extends('layouts.app')
@section('title', 'Handover Details')
@section('page-title', 'Handover Report: ' . $handover->handover_no)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('handovers.index') }}">Handovers</a></li>
<li class="breadcrumb-item active">{{ $handover->handover_no }}</li>
@endsection

@section('content')
<style>
    @media print {
        #sidebar, #top-navbar, .btn, .breadcrumb, .alert, .modal, .card-header, .no-print {
            display: none !important;
        }
        #main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .card {
            border: 0 !important;
            box-shadow: none !important;
        }
        body {
            background: #fff;
            color: #000;
        }
    }

    .ho-detail-bar {
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--card-border, #e2e8f0);
        border-radius: 14px;
        padding: 0.9rem 1.1rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem 1rem;
    }

    .ho-status-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        min-width: 0;
    }

    .ho-status-label {
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-secondary, #64748b);
    }

    .ho-status-group .badge {
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0.42em 0.78em;
        border-radius: 8px;
        white-space: normal;
        text-align: left;
        line-height: 1.3;
    }

    .ho-actions-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 0.45rem;
    }

    .ho-action-form {
        display: inline-flex;
        margin: 0;
    }

    .ho-actions-wrap > .btn,
    .ho-actions-wrap > .ho-action-form > .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.38rem;
        white-space: nowrap;
        font-size: 0.79rem;
        font-weight: 600;
        padding: 0.44rem 0.82rem;
        border-radius: 9px;
        line-height: 1.25;
    }

    .ho-amount-val {
        font-size: clamp(0.88rem, 1.5vw, 1.15rem);
        font-weight: 800;
        line-height: 1.25;
        word-break: break-word;
    }

    @media (max-width: 767.98px) {
        .ho-detail-bar {
            padding: 0.85rem;
            flex-direction: column;
            align-items: stretch;
            gap: 0.75rem;
        }

        .ho-status-group {
            justify-content: space-between;
            padding-bottom: 0.65rem;
            border-bottom: 1px solid var(--card-border, #e2e8f0);
        }

        .ho-actions-wrap {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
            width: 100%;
        }

        .ho-actions-wrap > .btn,
        .ho-actions-wrap > .ho-action-form,
        .ho-actions-wrap > .ho-action-form > .btn {
            width: 100%;
        }

        .ho-actions-wrap > .ho-btn-wide,
        .ho-actions-wrap > .ho-action-form.ho-btn-wide {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 359.98px) {
        .ho-actions-wrap {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Action Buttons / Status Banner -->
<div class="ho-detail-bar mb-4 no-print">
    <div class="ho-status-group">
        <span class="ho-status-label">Status</span>
        @if($handover->status === 'draft')
        <span class="badge bg-secondary">Draft</span>
        @elseif($handover->status === 'submitted')
        <span class="badge bg-primary">Submitted (Pending Owner Review)</span>
        @elseif($handover->status === 'approved')
        <span class="badge bg-info text-dark">Approved (Awaiting Cash Confirmation)</span>
        @elseif($handover->status === 'rejected')
        <span class="badge bg-danger">Rejected</span>
        @elseif($handover->status === 'returned')
        <span class="badge bg-warning text-dark">Returned for Modification</span>
        @elseif($handover->status === 'completed')
        <span class="badge bg-success">Completed</span>
        @endif
    </div>
    
    <div class="ho-actions-wrap">
        <!-- Print Button -->
        <button type="button" class="btn btn-sm btn-outline-custom" onclick="window.print()">
            <i class="bi bi-printer"></i>
            <span>Print Report</span>
        </button>
        <!-- Excel Download -->
        <a href="{{ route('handovers.export-excel', $handover) }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i>
            <span>Excel Report</span>
        </a>

        <!-- Admin Actions -->
        @if(auth()->user()->isShopAdmin() && in_array($handover->status, ['draft', 'returned', 'submitted']))
        <a href="{{ route('handovers.edit', $handover) }}" class="btn btn-sm btn-outline-warning {{ !in_array($handover->status, ['draft', 'rejected', 'returned']) ? 'ho-btn-wide' : '' }}">
            <i class="bi bi-pencil"></i>
            <span>{{ $handover->status === 'submitted' ? 'Edit & Resubmit' : 'Edit Report' }}</span>
        </a>
        @endif
        @if(auth()->user()->isShopAdmin() && in_array($handover->status, ['draft', 'rejected', 'returned']))
        <form method="POST" action="{{ route('handovers.submit', $handover) }}" class="ho-action-form {{ !in_array($handover->status, ['draft', 'returned', 'submitted']) ? 'ho-btn-wide' : '' }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-accent">
                <i class="bi bi-check-circle"></i>
                <span>Submit Report</span>
            </button>
        </form>
        @endif

        <!-- Owner Actions -->
        @if(auth()->user()->isOwner())
            @if($handover->status === 'submitted')
            <form method="POST" action="{{ route('handovers.approve', $handover) }}" class="ho-action-form">
                @csrf
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check-lg"></i>
                    <span>Approve</span>
                </button>
            </form>
            @elseif($handover->status === 'approved')
            <form method="POST" action="{{ route('handovers.disapprove', $handover) }}" class="ho-action-form">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to disapprove / revert approval for this handover report?')">
                    <i class="bi bi-x-lg"></i>
                    <span>Disapprove</span>
                </button>
            </form>
            @endif

            @if($handover->status === 'submitted' || $handover->status === 'approved')
            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                <i class="bi bi-x-circle"></i>
                <span>Reject</span>
            </button>
            <button type="button" class="btn btn-sm btn-warning text-dark ho-btn-wide" data-bs-toggle="modal" data-bs-target="#returnModal">
                <i class="bi bi-arrow-left-right"></i>
                <span>Return for Modification</span>
            </button>
            @endif

            <button type="button" class="btn btn-sm btn-outline-info ho-btn-wide" data-bs-toggle="modal" data-bs-target="#assignCommissionModal">
                <i class="bi bi-award"></i>
                <span>Assign Commission</span>
            </button>

            @if($handover->status === 'submitted' || $handover->status === 'approved')
            <button type="button" class="btn btn-sm btn-primary ho-btn-wide" data-bs-toggle="modal" data-bs-target="#confirmReceiptModal">
                <i class="bi bi-cash-stack"></i>
                <span>Confirm Cash Received</span>
            </button>
            @endif
        @endif
    </div>
</div>

@if($handover->status === 'rejected')
<div class="alert alert-danger py-2 px-3 mb-4 no-print">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Rejection Remarks:</strong> "{{ $handover->received_remarks }}"
</div>
@elseif($handover->status === 'returned')
<div class="alert alert-warning py-2 px-3 mb-4 no-print">
    <i class="bi bi-info-circle-fill me-2 text-dark"></i><strong class="text-dark">Modification Feedback:</strong> <span class="text-dark">"{{ $handover->received_remarks }}"</span>
</div>
@endif

<div class="row g-4">
    <!-- Handover Financial Summary -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header"><i class="bi bi-file-earmark-text me-2" style="color:var(--accent);"></i>Report Information</div>
            <div class="card-body py-3">
                <div class="row g-2 mb-3 border-bottom pb-2">
                    <div class="col-6">
                        <span class="text-muted small">Handover No:</span>
                        <div class="fw-bold">{{ $handover->handover_no }}</div>
                    </div>
                    <div class="col-6">
                        <span class="text-muted small">Shop:</span>
                        <div class="fw-bold">{{ $handover->shop->shop_name }}</div>
                    </div>
                    <div class="col-6">
                        <span class="text-muted small">Shop Admin:</span>
                        <div class="fw-bold">{{ $handover->shopAdmin->name }}</div>
                    </div>
                    <div class="col-6">
                        <span class="text-muted small">Period:</span>
                        <div class="fw-bold small">{{ $handover->start_date->format('Y-m-d') }} to {{ $handover->end_date->format('Y-m-d') }}</div>
                    </div>
                </div>

                <div class="mb-3 py-2 border-bottom">
                    <div class="d-flex justify-content-between text-muted mb-1">
                        <span class="small">Total Owner Sales:</span>
                        <span class="fw-bold">TZS {{ number_format($handover->total_owner_sales, 0) }}</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted mb-1">
                        <span class="small">Total Expenses:</span>
                        <span class="fw-bold text-danger">- TZS {{ number_format($handover->total_expenses, 0) }}</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted mb-2">
                        <span class="small">Assigned Commission:</span>
                        <span class="fw-bold text-info">TZS {{ number_format($handover->commission_amount ?? 0, 0) }}</span>
                    </div>
                    @if(!auth()->user()->isOwner())
                    <div class="d-flex justify-content-between border-top pt-2">
                        <span class="fw-bold">Admin Net Profit:</span>
                        <span class="fw-bold text-success">TZS {{ number_format($handover->net_profit, 0) }}</span>
                    </div>
                    @endif
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 rounded border text-center bg-light">
                            <span class="text-muted small d-block">Expected Amount</span>
                            <div class="ho-amount-val text-accent mb-0">TZS {{ number_format($ho = $handover->expected_amount, 0) }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded border text-center bg-light">
                            <span class="text-muted small d-block">Actual Submitted</span>
                            <div class="ho-amount-val text-accent mb-0">TZS {{ number_format($handover->actual_amount, 0) }}</div>
                        </div>
                    </div>
                </div>

                <!-- Difference status -->
                @if($handover->difference_status !== 'exact')
                <div class="alert {{ $handover->difference_status === 'shortage' ? 'alert-danger' : 'alert-success' }} py-2 px-3 mb-3">
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold">Difference Status:</span>
                        <span class="fw-800">{{ strtoupper($handover->difference_status) }} (TZS {{ number_format($handover->difference, 0) }})</span>
                    </div>
                    @if($handover->difference_reason)
                    <div class="mt-2 small text-dark">
                        <strong>Reason:</strong> "{{ $handover->difference_reason }}"
                    </div>
                    @endif
                </div>
                @else
                <div class="alert alert-secondary py-1 px-3 mb-3 text-center">
                    <i class="bi bi-check-circle-fill text-success me-1"></i> Expected and Actual amounts match exactly.
                </div>
                @endif

                @if($handover->notes)
                <div class="mb-3">
                    <span class="text-muted small">Notes:</span>
                    <p class="mb-0 bg-light p-2 rounded small" style="white-space: pre-line;">{{ $handover->notes }}</p>
                </div>
                @endif

                @if($handover->attachment_path)
                <div class="mb-3 no-print">
                    <span class="text-muted small d-block mb-1">Supporting Evidence / Attachment:</span>
                    <a href="{{ asset('media/' . $handover->attachment_path) }}" target="_blank" class="btn btn-xs btn-outline-custom w-100 py-2">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i> View / Download Attachment
                    </a>
                </div>
                @endif
            </div>
        </div>

        <!-- Cash Confirmation Details -->
        @if($handover->status === 'completed')
        <div class="card border-0 shadow-sm border-start border-success border-4">
            <div class="card-header bg-success text-white"><i class="bi bi-check2-all me-2"></i>Cash Confirmation Details</div>
            <div class="card-body">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <span class="text-muted small">Amount Received:</span>
                        <div class="fw-bold text-success" style="font-size: 1.1rem;">TZS {{ number_format($handover->amount_received, 0) }}</div>
                    </div>
                    <div class="col-6">
                        <span class="text-muted small">Confirmed By:</span>
                        <div class="fw-bold">{{ $handover->receiver->name }}</div>
                    </div>
                    <div class="col-12">
                        <span class="text-muted small">Confirmed Date:</span>
                        <div class="fw-bold">{{ $handover->received_at ? $handover->received_at->format('Y-m-d H:i') : 'N/A' }}</div>
                    </div>
                </div>
                @if($handover->received_remarks)
                <div>
                    <span class="text-muted small">Confirmation Remarks:</span>
                    <p class="mb-0 bg-light p-2 rounded small">{{ $handover->received_remarks }}</p>
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- Linked Transactions Details Table -->
    <div class="col-md-7">
        <!-- Sales Log -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header"><i class="bi bi-cart-check-fill me-2" style="color:#3fb950;"></i>Sales Log ({{ $sales->count() }})</div>
            <div class="card-body p-0 table-responsive" style="max-height: 250px; overflow: auto;">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th class="text-nowrap">Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th class="text-nowrap">Qty</th>
                            <th class="text-end text-nowrap">Selling Price</th>
                            @if(auth()->user()->isOwner())
                            <th class="text-end text-nowrap">Cost</th>
                            @endif
                            <th class="text-end text-nowrap">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $i = 1 @endphp
                        @php
                            $isIndependent = \App\Models\Setting::get('store_pricing_mode', 'INDEPENDENT') === 'INDEPENDENT';
                        @endphp
                        @forelse($sales as $sale)
                            @foreach($sale->items as $item)
                                @if($item->is_admin_stock)
                                    @continue
                                @endif
                                @php
                                    $priceVal = ($isIndependent && $sale->shop_id !== null) ? ($item->owner_realized_sp ?? $item->selling_price) : ($item->shop_realized_sp ?? $item->selling_price);
                                @endphp
                                <tr>
                                    <td>{{ $i++ }}</td>
                                    <td class="small text-nowrap">{{ $sale->sale_date->format('Y-m-d') }}</td>
                                    <td style="min-width: 140px;">{{ $item->display_name }}</td>
                                    <td>
                                        <span class="badge bg-primary" style="font-size:0.6rem;">Owner</span>
                                    </td>
                                    <td class="text-nowrap">{{ $item->quantity }} <small class="text-muted">{{ $item->unit_symbol }}</small></td>
                                    <td class="text-end text-nowrap">TZS {{ number_format($priceVal, 0) }}</td>
                                    @if(auth()->user()->isOwner())
                                    <td class="text-end text-muted text-nowrap">TZS {{ number_format($item->owner_cost_price, 0) }}</td>
                                    @endif
                                    <td class="text-end fw-bold text-nowrap">TZS {{ number_format($priceVal * $item->quantity, 0) }}</td>
                                </tr>
                            @endforeach
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isOwner() ? 8 : 7 }}" class="text-center py-3 text-muted">No sales in this report.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Expenses Ledger -->
        <div class="card border-0 shadow-sm">
            <div class="card-header"><i class="bi bi-wallet2 me-2" style="color:#e94560;"></i>Expenses Ledger ({{ $expenses->count() }})</div>
            <div class="card-body p-0 table-responsive" style="max-height: 250px; overflow: auto;">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th class="text-nowrap">Date</th>
                            <th>Category</th>
                            <th>Activity</th>
                            <th>Description</th>
                            <th class="text-end text-nowrap">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $index => $exp)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="small text-nowrap">{{ $exp->activity_date->format('Y-m-d') }}</td>
                            <td class="text-nowrap"><span class="badge bg-light text-dark">{{ $exp->category->name }}</span></td>
                            <td style="min-width: 120px;"><strong>{{ $exp->activity }}</strong></td>
                            <td class="text-muted small" style="min-width: 150px;">{{ $exp->description }}</td>
                            <td class="text-end fw-bold text-danger text-nowrap">TZS {{ number_format($exp->amount, 0) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-3 text-muted">No approved expenses in this report.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if(isset($editRequests) && $editRequests->isNotEmpty())
<div class="card border-0 shadow-sm mt-4 no-print">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-shield-lock-fill me-2 text-warning"></i>Post-Handover Edit &amp; Return Requests</span>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
            {{ $editRequests->where('status', 'pending')->count() }} Pending
        </span>
    </div>
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Record</th>
                        <th>Action</th>
                        <th>Requested By</th>
                        <th>Reason</th>
                        <th>Status</th>
                        @if(auth()->user()->isOwner())
                        <th class="text-end">Owner Decision</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($editRequests as $er)
                    <tr>
                        <td class="fw-600">
                            @if($er->record_type === 'sale')
                                <a href="{{ route('sales.show', $er->record_id) }}" class="text-decoration-none">{{ $er->record_label }}</a>
                            @else
                                {{ $er->record_label }}
                            @endif
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $er->action_label }}</span></td>
                        <td class="small">{{ $er->requester?->name ?? 'User' }}<div class="text-muted" style="font-size:.7rem;">{{ $er->created_at?->format('M d, Y H:i') }}</div></td>
                        <td class="small" style="max-width:260px;">{{ $er->reason }}</td>
                        <td>
                            @if($er->status === 'pending')
                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                            @elseif($er->status === 'approved')
                                <span class="badge bg-info text-dark"><i class="bi bi-unlock-fill me-1"></i>Unlocked</span>
                            @elseif($er->status === 'consumed')
                                <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Completed &amp; Re-Locked</span>
                            @else
                                <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i>Rejected</span>
                            @endif
                            @if($er->review_remarks)
                                <div class="small text-muted mt-1" style="font-size:.7rem;">Note: {{ $er->review_remarks }}</div>
                            @endif
                        </td>
                        @if(auth()->user()->isOwner())
                        <td class="text-end">
                            @if($er->status === 'pending')
                                <button type="button" class="btn btn-xs btn-success owner-approve-unlock-btn me-1"
                                        data-request-id="{{ $er->id }}"
                                        data-label="{{ $er->record_label }} ({{ $er->action_label }})"
                                        data-reason="{{ $er->reason }}">
                                    <i class="bi bi-unlock-fill me-1"></i>Approve
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-danger owner-reject-unlock-btn"
                                        data-request-id="{{ $er->id }}"
                                        data-label="{{ $er->record_label }}">
                                    <i class="bi bi-x-lg me-1"></i>Reject
                                </button>
                            @else
                                <span class="text-muted small">{{ $er->reviewer?->name ?? '—' }}</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@include('partials.handover_lock_modals')

<!-- Reject Modal (Owner) -->
@if(auth()->user()->isOwner() && ($handover->status === 'submitted' || $handover->status === 'approved'))
<div class="modal fade no-print" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('handovers.reject', $handover) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Reject Handover Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Rejection Remarks / Reason <span class="text-danger">*</span></label>
                        <textarea name="remarks" class="form-control" rows="3" placeholder="Enter reason for rejection" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-danger">Confirm Reject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Return Modal (Owner) -->
<div class="modal fade no-print" id="returnModal" tabindex="-1" aria-labelledby="returnModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('handovers.return', $handover) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="returnModalLabel">Return Handover Report for Modification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Modification Feedback / Reason <span class="text-danger">*</span></label>
                        <textarea name="remarks" class="form-control" rows="3" placeholder="Explain what needs to be changed or corrected" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-warning">Confirm Return</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Assign Commission Modal (Owner) -->
@if(auth()->user()->isOwner())
<div class="modal fade no-print" id="assignCommissionModal" tabindex="-1" aria-labelledby="assignCommissionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('handovers.assign-commission', $handover) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="assignCommissionModalLabel"><i class="bi bi-award me-2 text-info"></i>Assign Commission to Shop Admin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Shop Admin <span class="text-danger">*</span></label>
                        <select name="shop_admin_id" class="form-select form-select-sm" required>
                            @foreach($shopAdmins as $adminUser)
                            <option value="{{ $adminUser->id }}" {{ $handover->shop_admin_id == $adminUser->id ? 'selected' : '' }}>
                                {{ $adminUser->name }} ({{ $adminUser->email }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Commission Amount Assigned <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">TZS</span>
                            <input type="text" id="owner_commission_display" class="form-control" placeholder="Enter commission amount" value="{{ number_format((float)($handover->commission_amount ?? 0), 0, '.', ',') }}" required>
                            <input type="hidden" name="commission_amount" id="owner_commission_amount" value="{{ $handover->commission_amount ?? 0 }}">
                        </div>
                        <div class="form-text small" style="font-size: 0.65rem;">Commission amount to be awarded to the selected shop admin for this handover.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-info text-white">Save Commission</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Confirm Receipt Modal (Owner) -->
@if(auth()->user()->isOwner() && ($handover->status === 'submitted' || $handover->status === 'approved'))
<div class="modal fade no-print" id="confirmReceiptModal" tabindex="-1" aria-labelledby="confirmReceiptModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('handovers.confirm-receipt', $handover) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmReceiptModalLabel">Confirm Cash Received & Finalize Commission</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Shop Admin Receiving Commission</label>
                        <select name="shop_admin_id" class="form-select form-select-sm">
                            @foreach($shopAdmins as $adminUser)
                            <option value="{{ $adminUser->id }}" {{ $handover->shop_admin_id == $adminUser->id ? 'selected' : '' }}>
                                {{ $adminUser->name }} ({{ $adminUser->email }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Assigned Commission Amount</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">TZS</span>
                            <input type="text" id="receipt_commission_display" class="form-control" placeholder="Enter commission amount" value="{{ number_format((float)($handover->commission_amount ?? 0), 0, '.', ',') }}">
                            <input type="hidden" name="commission_amount" id="receipt_commission_amount" value="{{ $handover->commission_amount ?? 0 }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Amount Actually Received <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">TZS</span>
                            <input type="text" id="amount_received_display" class="form-control" placeholder="Enter received cash" value="{{ number_format((float)$handover->actual_amount, 0, '.', ',') }}" required>
                            <input type="hidden" name="amount_received" id="amount_received" value="{{ $handover->actual_amount }}">
                        </div>
                        <div class="form-text small" style="font-size: 0.65rem;">Defaults to the actual amount submitted by the Shop Admin.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Remarks</label>
                        <textarea name="received_remarks" class="form-control" rows="3" placeholder="Add confirmation comments or bank references"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-success">Confirm Received</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function() {
        function formatNumber(val) {
            var clean = val.replace(/[^\d.]/g, '');
            if (!clean) return '';
            var parts = clean.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return parts.join('.');
        }

        function setupFormattedInput(displayId, hiddenId) {
            var displayInput = document.getElementById(displayId);
            var hiddenInput = document.getElementById(hiddenId);

            if (displayInput && hiddenInput) {
                displayInput.addEventListener('input', function(e) {
                    var selectionStart = this.selectionStart;
                    var originalLen = this.value.length;

                    var rawVal = this.value.replace(/,/g, '');
                    hiddenInput.value = rawVal;

                    this.value = formatNumber(this.value);

                    var newLen = this.value.length;
                    this.selectionStart = selectionStart + (newLen - originalLen);
                    this.selectionEnd = selectionStart + (newLen - originalLen);
                });
            }
        }

        setupFormattedInput('amount_received_display', 'amount_received');
        setupFormattedInput('owner_commission_display', 'owner_commission_amount');
        setupFormattedInput('receipt_commission_display', 'receipt_commission_amount');
    });
</script>

@if($print ?? false)
<script>
    window.addEventListener('DOMContentLoaded', () => {
        window.print();
    });
</script>
@endif
@endsection
