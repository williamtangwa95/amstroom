@extends('layouts.app')
@section('title', 'Products')
@section('page-title', 'Product Management')
@section('breadcrumb')
<li class="breadcrumb-item active">Products</li>
@endsection
@section('content')
<style>
    .items-table-card {
        overflow: hidden;
    }
    .items-table-card #itemsTable_wrapper > .row:first-child,
    .items-table-card #itemsTable_wrapper > .row:last-child {
        padding-left: 0.25rem;
        padding-right: 0.25rem;
    }
    .items-table-card #itemsTable_wrapper .dataTables_length,
    .items-table-card #itemsTable_wrapper .dataTables_filter,
    .items-table-card #itemsTable_wrapper .dataTables_info,
    .items-table-card #itemsTable_wrapper .dataTables_paginate {
        padding-left: 0.25rem;
        padding-right: 0.25rem;
    }
    #itemsTable {
        width: 100% !important;
        max-width: 100% !important;
        font-size: 0.8rem;
    }
    #itemsTable > :not(caption) > * > * {
        padding: 0.58rem 0.45rem;
        vertical-align: middle;
    }
    #itemsTable thead th {
        font-size: 0.68rem !important;
        letter-spacing: 0.03em !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        vertical-align: middle !important;
    }
    #itemsTable thead th.sorting,
    #itemsTable thead th.sorting_asc,
    #itemsTable thead th.sorting_desc {
        padding-right: 1.25rem !important;
    }
    #itemsTable th.check-col,
    #itemsTable td.check-col {
        width: 30px;
        padding-left: 0.35rem;
        padding-right: 0.35rem;
    }
    #itemsTable th.iter-col,
    #itemsTable td.iter-col {
        width: 36px;
        white-space: nowrap;
    }
    #itemsTable.dtr-inline.collapsed th.iter-col,
    #itemsTable.dtr-inline.collapsed td.iter-col {
        width: 56px;
    }
    #itemsTable th.primary-col,
    #itemsTable td.primary-col {
        min-width: 165px;
        white-space: normal;
    }
    #itemsTable th.cat-col,
    #itemsTable td.cat-col {
        max-width: 115px;
        white-space: normal;
    }
    #itemsTable th.unit-col,
    #itemsTable td.unit-col,
    #itemsTable th.warranty-col,
    #itemsTable td.warranty-col,
    #itemsTable th.stock-col,
    #itemsTable td.stock-col,
    #itemsTable th.pos-col,
    #itemsTable td.pos-col {
        white-space: nowrap;
    }
    #itemsTable th.brand-col,
    #itemsTable td.brand-col {
        max-width: 130px;
        font-size: 0.78rem;
        line-height: 1.25;
        white-space: normal;
        word-break: break-word;
    }
    #itemsTable th.actions-col,
    #itemsTable td.actions-col {
        white-space: nowrap !important;
        text-align: right;
    }
    #itemsTable .items-row-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.25rem;
        flex-wrap: nowrap;
    }
    #itemsTable tr.child .dtr-data .items-row-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-start;
        gap: 0.35rem;
    }
    #itemsTable .items-pos-switch {
        display: inline-flex;
        align-items: center;
        margin: 0;
        padding-left: 2.1em;
        min-height: auto;
    }
    #itemsTable .items-pos-switch .form-check-input {
        cursor: pointer;
        width: 28px;
        height: 15px;
        margin-top: 0;
        margin-left: -2.1em;
    }
    #itemsTable .btn,
    #itemsTable .btn-xs {
        padding: 3px 6px !important;
        font-size: 0.74rem !important;
        line-height: 1.25 !important;
        min-height: auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    #itemsTable .btn .bi {
        font-size: 0.76rem !important;
    }
    @media (max-width: 767.98px) {
        #itemsTable th.primary-col,
        #itemsTable td.primary-col {
            min-width: 0 !important;
        }
    }
</style>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="mb-0 fw-700">All Products</h5>
        <small style="color:var(--text-secondary);">Manage your product catalog</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-info d-none" id="btnOpenBulkAssignTop" data-bs-toggle="modal" data-bs-target="#bulkAssignUnitModal">
            <i class="bi bi-rulers me-1"></i> Assign Unit (<span class="selected-count-badge">0</span>)
        </button>
        <button type="button" class="btn btn-outline-custom" data-bs-toggle="modal" data-bs-target="#categoryPosComponentsModal" id="btnOpenCategoryPosModal" title="Enable or disable POS Added Components visibility by category">
            <i class="bi bi-sliders me-1"></i> POS Components by Category
        </button>
        <button type="button" class="btn btn-outline-custom" data-bs-toggle="modal" data-bs-target="#uploadProductsModal">
            <i class="bi bi-file-earmark-excel me-1"></i> Upload Products
        </button>
        <button type="button" class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#addItemModal" id="btnNewItem">
            <i class="bi bi-plus-circle me-1"></i> Add Product
        </button>
    </div>
</div>
<div class="card shadow-sm border-0 items-table-card">
    <div class="card-body p-2 p-md-3">
        <!-- Filters Toolbar -->
        <div class="row g-2 align-items-end mb-3">
            <div class="col-12 col-sm-5 col-md-4">
                <label for="filterItemCategory" class="form-label small fw-600 mb-1" style="color:var(--text-secondary);">Filter by Category</label>
                <select id="filterItemCategory" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->category_name }} ({{ $cat->pos_component_items_count ?? 0 }}/{{ $cat->total_items_count ?? 0 }} POS)</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-5 col-md-4">
                <label for="filterPosComponent" class="form-label small fw-600 mb-1" style="color:var(--text-secondary);">POS Added Components</label>
                <select id="filterPosComponent" class="form-select form-select-sm">
                    <option value="">All Products</option>
                    <option value="1">Visible on POS Components</option>
                    <option value="0">Hidden from POS Components</option>
                </select>
            </div>
            <div class="col-12 col-sm-2 col-md-4 d-flex justify-content-sm-end">
                <button type="button" id="btnResetItemFilters" class="btn btn-sm btn-outline-custom d-none">
                    <i class="bi bi-x-circle me-1"></i> Reset Filters
                </button>
            </div>
        </div>

        <!-- Bulk Action Toolbar -->
        <div id="bulkActionBar" class="alert py-2 px-3 mb-3 d-none align-items-center justify-content-between flex-wrap gap-2" style="background: rgba(88, 166, 255, 0.1); border: 1px solid rgba(88, 166, 255, 0.25); color: var(--text-primary); border-radius: 8px;">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check2-square text-accent fs-5"></i>
                <span><strong id="selectedCountText">0</strong> product(s) selected</span>
                <button type="button" class="btn btn-xs btn-link text-decoration-none text-muted p-0 ms-2" id="btnClearSelection" style="font-size:0.75rem;">Clear selection</button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-success" id="btnBulkEnablePosComponent">
                    <i class="bi bi-eye me-1"></i> Show on POS Components
                </button>
                <button type="button" class="btn btn-sm btn-outline-warning" id="btnBulkDisablePosComponent">
                    <i class="bi bi-eye-slash me-1"></i> Hide from POS Components
                </button>
                <button type="button" class="btn btn-sm btn-accent" data-bs-toggle="modal" data-bs-target="#bulkAssignUnitModal">
                    <i class="bi bi-rulers me-1"></i> Assign Unit to Selected
                </button>
            </div>
        </div>

        <table class="table table-hover align-middle w-100 dt-mobile-table dt-has-checkbox" id="itemsTable">
            <thead>
                <tr>
                    <th data-priority="1000" class="min-tablet-l text-center no-sort check-col">
                        <input type="checkbox" class="form-check-input" id="selectAllItems" title="Select all on this page">
                    </th>
                    <th data-priority="1" class="all iter-col text-center">#</th>
                    <th data-priority="1" class="all primary-col">Product</th>
                    <th data-priority="6" class="min-tablet-l cat-col">Category</th>
                    <th data-priority="9" class="min-tablet-l unit-col text-center">Unit</th>
                    <th data-priority="8" class="min-tablet-l brand-col">Brand / Model</th>
                    <th data-priority="10" class="min-tablet-l warranty-col">Warranty</th>
                    <th data-priority="4" class="min-tablet-l stock-col text-center">Main Stock</th>
                    <th data-priority="5" class="min-tablet-l stock-col text-center">Shop Stock</th>
                    <th data-priority="3" class="min-tablet-l pos-col text-center no-sort">POS Component</th>
                    <th data-priority="2" class="min-tablet-l no-sort text-end actions-col">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- POS Components by Category Modal -->
<div class="modal fade" id="categoryPosComponentsModal" tabindex="-1" aria-labelledby="categoryPosComponentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="categoryPosComponentsModalLabel">
                    <i class="bi bi-sliders text-accent me-2"></i>POS Added Components by Category
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 mb-3 rounded" style="background:rgba(63,185,80,0.08); border:1px solid rgba(63,185,80,0.22); font-size:.82rem;">
                    <i class="bi bi-info-circle-fill text-success me-1"></i>
                    Choose which categories should appear in the <strong>POS "Add Component"</strong> dropdown. Changes automatically apply across <strong>all shops</strong> whenever the item exists in stock (including Admin Stock).
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="position-relative flex-grow-1" style="max-width: 280px;">
                        <input type="text" id="catPosSearchInput" class="form-control form-control-sm ps-4" placeholder="Search category...">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size:.78rem;"></i>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-xs btn-success px-2.5 py-1 d-none" id="btnEnableSelectedCategories">
                            <i class="bi bi-eye me-1"></i> Enable Selected (<span class="cat-selected-count">0</span>)
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-warning px-2.5 py-1 d-none" id="btnDisableSelectedCategories">
                            <i class="bi bi-eye-slash me-1"></i> Disable Selected (<span class="cat-selected-count">0</span>)
                        </button>
                    </div>
                </div>

                <div class="table-responsive border rounded" style="max-height: 380px;">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size:.83rem;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 36px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="selectAllCategoriesPos" title="Select all categories">
                                </th>
                                <th>Category</th>
                                <th class="text-center" style="width: 140px;">Visible / Total</th>
                                <th class="text-center" style="width: 130px;">POS Component</th>
                            </tr>
                        </thead>
                        <tbody id="categoryPosComponentsList">
                            <tr><td colspan="4" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading categories...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Assign Unit Modal -->
<div class="modal fade" id="bulkAssignUnitModal" tabindex="-1" aria-labelledby="bulkAssignUnitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="bulkAssignUnitModalLabel">
                    <i class="bi bi-rulers text-accent me-2"></i>Assign Unit to Selected Products
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bulkAssignUnitForm">
                @csrf
                <div class="modal-body">
                    <div class="p-3 mb-3 rounded" style="background:rgba(88,166,255,0.08); border:1px solid rgba(88,166,255,0.2);">
                        <div class="small fw-600 mb-1" style="color:var(--text-secondary);">Target Products:</div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary" id="modalSelectedCountBadge">0 selected</span>
                            <span class="small text-muted">All selected products will be updated with the chosen unit.</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bulk_unit_id" class="form-label fw-600 mb-1" style="font-size:0.85rem;">Select Measurement Unit *</label>
                        <select name="unit_id" id="bulk_unit_id" class="form-select form-select-sm" required style="background:var(--input-bg); border-color:var(--input-border); color:var(--text-primary);">
                            <option value="">-- Choose Unit to Assign --</option>
                            @foreach($units as $u)
                            <option value="{{ $u->id }}" {{ $u->is_default ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->symbol }}) {{ $u->description ? '— ' . $u->description : '' }}
                            </option>
                            @endforeach
                        </select>
                        <div class="form-text small" style="color:var(--text-secondary);">
                            This will update the measurement unit for all checked products and reflect across Stock, Main Store, POS, and Reports.
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-accent" id="btnSubmitBulkAssign">
                        <i class="bi bi-check-lg me-1"></i> Apply Unit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Product Modal -->
@php
    $itemModalErr = $errors->any() && in_array(old('_modal'), ['add_item', 'edit_item'], true);
    $itemModalIsEdit = $itemModalErr && old('_modal') === 'edit_item';
@endphp
<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="addItemModalLabel">
                    <i class="bi bi-box-seam me-2" style="color:var(--accent-blue);"></i>
                    <span id="itemModalTitleText">{{ $itemModalIsEdit ? 'Edit Product' : 'New Product' }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addItemForm" method="POST" action="{{ $itemModalIsEdit ? old('_action', route('items.store')) : route('items.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="itemFormMethod" value="{{ $itemModalIsEdit ? 'PUT' : 'POST' }}">
                <input type="hidden" name="_modal" id="itemFormModalTag" value="{{ $itemModalIsEdit ? 'edit_item' : 'add_item' }}">
                <input type="hidden" name="_action" id="itemFormActionMirror" value="{{ $itemModalIsEdit ? old('_action') : '' }}">
                <div class="modal-body">
                    @if($itemModalErr)
                    <div class="alert alert-danger border-0 rounded-3 mb-3 py-2 px-3" style="font-size:.82rem;">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="item_name" id="itemInputName" class="form-control" value="{{ $itemModalErr ? old('item_name') : '' }}" placeholder="e.g. HP EliteBook 840 G8" required maxlength="150">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="itemInputCategory" class="form-select" required>
                                <option value="">Select category...</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" data-is-pos-component="{{ $cat->is_pos_component ? '1' : '0' }}" {{ $itemModalErr && old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->category_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Measurement Unit</label>
                            <select name="unit_id" id="itemInputUnit" class="form-select">
                                <option value="">-- Select Unit (Default: Piece / pc) --</option>
                                @foreach($units as $u)
                                <option value="{{ $u->id }}" data-is-default="{{ $u->is_default ? '1' : '0' }}" {{ ($itemModalErr ? old('unit_id') == $u->id : $u->is_default) ? 'selected' : '' }}>
                                    {{ $u->name }} ({{ $u->symbol }})
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Brand</label>
                            <input type="text" name="brand" id="itemInputBrand" class="form-control" value="{{ $itemModalErr ? old('brand') : '' }}" placeholder="e.g. HP, Dell, Logitech" maxlength="100">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Model</label>
                            <input type="text" name="model" id="itemInputModel" class="form-control" value="{{ $itemModalErr ? old('model') : '' }}" placeholder="e.g. 840 G8" maxlength="100">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Warranty Period</label>
                            <input type="text" name="warranty_period" id="itemInputWarranty" class="form-control" value="{{ $itemModalErr ? old('warranty_period') : '' }}" placeholder="e.g. 1 Year, 6 Months" maxlength="50">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Specifications</label>
                            <textarea name="specification" id="itemInputSpec" class="form-control" rows="3" placeholder="Core i7, 16GB RAM, 512GB SSD...">{{ $itemModalErr ? old('specification') : '' }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-600" style="color:var(--text-secondary);">Product Image (Optional, Max {{ \App\Models\Setting::get('max_upload_size_mb', 5) }}MB)</label>
                            <div id="editItemCurrentImageWrap" class="mb-2 d-none">
                                <img id="editItemCurrentImage" src="" alt="Product Image" class="rounded img-thumbnail" style="max-height:85px;">
                            </div>
                            <input type="file" name="image" id="itemInputImage" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif">
                            <small class="text-muted" style="font-size:.72rem;">Allowed formats: JPG, JPEG, PNG, GIF, WebP.</small>
                        </div>
                        <div class="col-12">
                            <div class="p-2.5 rounded d-flex align-items-center justify-content-between gap-3" style="background:rgba(63,185,80,.06); border:1px solid rgba(63,185,80,.22);">
                                <div>
                                    <div class="fw-600 small" style="color:var(--text-primary);"><i class="bi bi-puzzle me-1 text-success"></i>Visible on POS Added Components</div>
                                    <div class="text-muted" style="font-size:.73rem;">Allow this product to appear in the POS "Add Component" dropdown across all shops (when in stock, including admin stock).</div>
                                </div>
                                <div class="form-check form-switch mb-0 flex-shrink-0">
                                    <input type="hidden" name="is_pos_component" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_pos_component" id="itemInputIsPosComponent" value="1" {{ $itemModalErr && old('is_pos_component') ? 'checked' : '' }} style="cursor:pointer;width:38px;height:20px;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-accent">
                        <i class="bi bi-save me-1"></i> <span id="btnSaveItemText">{{ $itemModalIsEdit ? 'Update Product' : 'Save Product' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Product Modal -->
<div class="modal fade" id="viewItemModal" tabindex="-1" aria-labelledby="viewItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="viewItemModalLabel">
                    <i class="bi bi-box-seam me-2" style="color:var(--accent-blue);"></i>
                    <span id="viewItemTitle">Product Details</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewItemBody">
                <div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading product details...</div>
            </div>
            <div class="modal-footer justify-content-between" style="border-top:1px solid var(--card-border);">
                <a href="#" id="btnViewItemFullPage" class="btn btn-sm btn-outline-custom">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Full Details
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-sm btn-accent" id="btnViewItemToEdit">
                        <i class="bi bi-pencil me-1"></i> Edit Product
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Products Modal -->
<div class="modal fade" id="uploadProductsModal" tabindex="-1" aria-labelledby="uploadProductsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="uploadProductsModalLabel"><i class="bi bi-file-earmark-excel text-accent me-2"></i>Upload Products</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('items.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="excel_file" class="form-label" style="font-size:0.8rem;">Excel/CSV File *</label>
                        <input type="file" name="excel_file" id="excel_file" class="form-control form-control-sm" required accept=".xlsx,.xls,.csv">
                        <p class="mt-2 small text-muted">Select an Excel or CSV file to import products.</p>
                    </div>
                    <div class="text-end">
                        <a href="{{ route('items.import-template') }}" class="btn btn-xs btn-outline-success">
                            <i class="bi bi-download me-1"></i> Download Template (.xlsx)
                        </a>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-accent">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    const selectedItemIds = new Set();

    function updateSelectionUI() {
        const count = selectedItemIds.size;
        $('.selected-count-badge').text(count);
        $('#selectedCountText').text(count);
        $('#modalSelectedCountBadge').text(count + ' selected');

        if (count > 0) {
            $('#bulkActionBar').removeClass('d-none').addClass('d-flex');
            $('#btnOpenBulkAssignTop').removeClass('d-none');
        } else {
            $('#bulkActionBar').removeClass('d-flex').addClass('d-none');
            $('#btnOpenBulkAssignTop').addClass('d-none');
        }

        // Update "Select All" checkbox state for current page
        const totalOnPage = $('.item-select-cb').length;
        const checkedOnPage = $('.item-select-cb:checked').length;
        if (totalOnPage > 0 && totalOnPage === checkedOnPage) {
            $('#selectAllItems').prop('checked', true).prop('indeterminate', false);
        } else if (checkedOnPage > 0) {
            $('#selectAllItems').prop('checked', false).prop('indeterminate', true);
        } else {
            $('#selectAllItems').prop('checked', false).prop('indeterminate', false);
        }
    }

    const table = $('#itemsTable').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: '{{ route("items.data") }}',
            data: function(d) {
                d.category_id = $('#filterItemCategory').val();
                d.pos_component = $('#filterPosComponent').val();
            }
        },
        columns: [
            { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false, responsivePriority: 1000, className: 'min-tablet-l text-center check-col' },
            { data: 'no', name: 'no', orderable: false, searchable: false, responsivePriority: 1, className: 'all iter-col text-center' },
            { data: 'product', name: 'product', responsivePriority: 1, className: 'all primary-col' },
            { data: 'category', name: 'category', responsivePriority: 6, className: 'min-tablet-l cat-col' },
            { data: 'unit', name: 'unit', orderable: false, searchable: false, responsivePriority: 9, className: 'min-tablet-l unit-col text-center' },
            { data: 'brand_model', name: 'brand_model', responsivePriority: 8, className: 'min-tablet-l brand-col' },
            { data: 'warranty', name: 'warranty', responsivePriority: 10, className: 'min-tablet-l warranty-col' },
            { data: 'main_stock', name: 'main_stock', orderable: false, searchable: false, responsivePriority: 4, className: 'min-tablet-l stock-col text-center' },
            { data: 'shop_stock', name: 'shop_stock', orderable: false, searchable: false, responsivePriority: 5, className: 'min-tablet-l stock-col text-center' },
            { data: 'pos_component', name: 'pos_component', orderable: false, searchable: false, responsivePriority: 3, className: 'min-tablet-l pos-col text-center' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, responsivePriority: 2, className: 'min-tablet-l actions-col text-end' }
        ],
        order: [[2, 'asc']],
        drawCallback: function() {
            // Restore checked state for items in selectedItemIds
            $('.item-select-cb').each(function() {
                if (selectedItemIds.has(this.value)) {
                    $(this).prop('checked', true);
                }
            });
            updateSelectionUI();
        }
    });

    function syncFilterResetBtn() {
        const hasFilter = Boolean($('#filterItemCategory').val() || $('#filterPosComponent').val());
        $('#btnResetItemFilters').toggleClass('d-none', !hasFilter);
    }

    $('#filterItemCategory, #filterPosComponent').on('change', function() {
        syncFilterResetBtn();
        table.ajax.reload();
    });

    $('#btnResetItemFilters').on('click', function() {
        $('#filterItemCategory').val('');
        $('#filterPosComponent').val('');
        syncFilterResetBtn();
        table.ajax.reload();
    });

    // Individual item POS Component toggle
    $('#itemsTable').on('change', '.toggle-pos-component-cb', function() {
        const cb = $(this);
        const url = cb.data('url');
        const isChecked = cb.is(':checked');
        const badge = cb.closest('td').find('.pos-comp-status-badge');

        cb.prop('disabled', true);
        $.ajax({
            url: url,
            type: 'PATCH',
            data: {
                _token: '{{ csrf_token() }}',
                enabled: isChecked ? 1 : 0
            },
            success: function(res) {
                cb.prop('disabled', false);
                if (badge.length) {
                    if (isChecked) {
                        badge.text('Visible').css({ background: 'rgba(63,185,80,.15)', color: '#3fb950' });
                    } else {
                        badge.text('Hidden').css({ background: 'rgba(148,163,184,.12)', color: '#94a3b8' });
                    }
                }
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: res.message || 'Updated!',
                    showConfirmButton: false,
                    timer: 2200,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            },
            error: function(xhr) {
                cb.prop('disabled', false).prop('checked', !isChecked);
                const msg = xhr.responseJSON?.message || 'Failed to update POS component visibility.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            }
        });
    });

    // Bulk Enable / Disable POS Component for selected items
    function bulkUpdatePosComponent(enabled) {
        if (selectedItemIds.size === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Products Selected',
                text: 'Please select at least one product first.',
                background: '#161b22',
                color: '#e6edf3'
            });
            return;
        }

        const btn = enabled ? $('#btnBulkEnablePosComponent') : $('#btnBulkDisablePosComponent');
        const origHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Updating...');

        $.ajax({
            url: '{{ route("items.bulk-pos-component") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                item_ids: Array.from(selectedItemIds),
                enabled: enabled ? 1 : 0
            },
            success: function(res) {
                btn.prop('disabled', false).html(origHtml);
                selectedItemIds.clear();
                updateSelectionUI();
                table.ajax.reload(null, false);

                Swal.fire({
                    icon: 'success',
                    title: enabled ? 'Visible on POS Components' : 'Hidden from POS Components',
                    text: res.message || 'Products updated successfully.',
                    timer: 2200,
                    showConfirmButton: false,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(origHtml);
                const msg = xhr.responseJSON?.message || 'Failed to update selected products.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            }
        });
    }

    $('#btnBulkEnablePosComponent').on('click', function() { bulkUpdatePosComponent(true); });
    $('#btnBulkDisablePosComponent').on('click', function() { bulkUpdatePosComponent(false); });

    // Category POS Components Modal Logic
    let cachedCatPosRows = [];
    const selectedCategoryIdsPos = new Set();

    function updateCatPosSelectionUI() {
        const count = selectedCategoryIdsPos.size;
        $('.cat-selected-count').text(count);
        $('#btnEnableSelectedCategories, #btnDisableSelectedCategories').toggleClass('d-none', count === 0);

        const visibleCbs = $('.cat-pos-select-cb:visible');
        const checkedVisible = visibleCbs.filter(':checked');
        if (visibleCbs.length > 0 && visibleCbs.length === checkedVisible.length) {
            $('#selectAllCategoriesPos').prop('checked', true).prop('indeterminate', false);
        } else if (checkedVisible.length > 0) {
            $('#selectAllCategoriesPos').prop('checked', false).prop('indeterminate', true);
        } else {
            $('#selectAllCategoriesPos').prop('checked', false).prop('indeterminate', false);
        }
    }

    function renderCategoryPosList() {
        const q = ($('#catPosSearchInput').val() || '').trim().toLowerCase();
        const filtered = cachedCatPosRows.filter(c => !q || (c.category_name || '').toLowerCase().includes(q));

        if (!filtered.length) {
            $('#categoryPosComponentsList').html('<tr><td colspan="4" class="text-center py-4 text-muted">No matching categories found.</td></tr>');
            updateCatPosSelectionUI();
            return;
        }

        let html = '';
        filtered.forEach(c => {
            const isChecked = c.is_pos_component || (c.total_items > 0 && c.enabled_items === c.total_items);
            const isPartial = !isChecked && c.enabled_items > 0;
            const badgeStyle = c.enabled_items > 0
                ? 'background:rgba(63,185,80,.15);color:#3fb950;'
                : 'background:rgba(148,163,184,.12);color:#94a3b8;';
            const isSelected = selectedCategoryIdsPos.has(String(c.id));

            html += `<tr>
                <td class="text-center">
                    <input type="checkbox" class="form-check-input cat-pos-select-cb" value="${c.id}" ${isSelected ? 'checked' : ''}>
                </td>
                <td class="fw-600">
                    ${escItem(c.category_name)}
                    ${isPartial ? '<span class="badge bg-warning text-dark ms-1" style="font-size:.65rem;">Partial</span>' : ''}
                </td>
                <td class="text-center">
                    <span class="badge" style="${badgeStyle} font-size:.73rem;">${c.enabled_items} / ${c.total_items} visible</span>
                </td>
                <td class="text-center">
                    <div class="form-check form-switch d-inline-flex align-items-center justify-content-center mb-0">
                        <input class="form-check-input cat-pos-toggle-switch" type="checkbox" role="switch" data-category-id="${c.id}" style="cursor:pointer;width:36px;height:18px;" ${isChecked ? 'checked' : ''}>
                    </div>
                </td>
            </tr>`;
        });
        $('#categoryPosComponentsList').html(html);
        updateCatPosSelectionUI();
    }

    function loadCategoryPosComponents() {
        $('#categoryPosComponentsList').html('<tr><td colspan="4" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading categories...</td></tr>');
        $.getJSON('{{ route("items.category-pos-components") }}').done(function(res) {
            cachedCatPosRows = res.categories || [];
            cachedCatPosRows.forEach(function(c) {
                $('#itemInputCategory option[value="' + c.id + '"]').attr('data-is-pos-component', c.is_pos_component ? '1' : '0').data('is-pos-component', c.is_pos_component ? 1 : 0);
                $('#filterItemCategory option[value="' + c.id + '"]').text(c.category_name + ' (' + c.enabled_items + '/' + c.total_items + ' POS)');
            });
            renderCategoryPosList();
        }).fail(function() {
            $('#categoryPosComponentsList').html('<tr><td colspan="4" class="text-center py-4 text-danger">Failed to load categories.</td></tr>');
        });
    }

    $('#categoryPosComponentsModal').on('show.bs.modal', function() {
        selectedCategoryIdsPos.clear();
        $('#catPosSearchInput').val('');
        loadCategoryPosComponents();
    });

    $('#catPosSearchInput').on('input', renderCategoryPosList);

    $(document).on('change', '.cat-pos-select-cb', function() {
        if (this.checked) {
            selectedCategoryIdsPos.add(String(this.value));
        } else {
            selectedCategoryIdsPos.delete(String(this.value));
        }
        updateCatPosSelectionUI();
    });

    $('#selectAllCategoriesPos').on('change', function() {
        const checked = this.checked;
        $('.cat-pos-select-cb:visible').each(function() {
            $(this).prop('checked', checked);
            if (checked) {
                selectedCategoryIdsPos.add(String(this.value));
            } else {
                selectedCategoryIdsPos.delete(String(this.value));
            }
        });
        updateCatPosSelectionUI();
    });

    function submitCategoryPosToggle(payload, onDone) {
        $.ajax({
            url: '{{ route("items.category-pos-component") }}',
            type: 'POST',
            data: Object.assign({ _token: '{{ csrf_token() }}' }, payload),
            success: function(res) {
                if (typeof onDone === 'function') onDone(true);
                loadCategoryPosComponents();
                table.ajax.reload(null, false);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: res.message || 'Category updated!',
                    showConfirmButton: false,
                    timer: 2600,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            },
            error: function(xhr) {
                if (typeof onDone === 'function') onDone(false);
                const msg = xhr.responseJSON?.message || 'Failed to update category.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            }
        });
    }

    $(document).on('change', '.cat-pos-toggle-switch', function() {
        const sw = $(this);
        const catId = sw.data('category-id');
        const isChecked = sw.is(':checked');
        sw.prop('disabled', true);
        submitCategoryPosToggle({ category_id: catId, enabled: isChecked ? 1 : 0 }, function(ok) {
            sw.prop('disabled', false);
            if (!ok) sw.prop('checked', !isChecked);
        });
    });

    $('#btnEnableSelectedCategories').on('click', function() {
        if (!selectedCategoryIdsPos.size) return;
        const btn = $(this);
        btn.prop('disabled', true);
        submitCategoryPosToggle({ category_ids: Array.from(selectedCategoryIdsPos), enabled: 1 }, function() {
            btn.prop('disabled', false);
            selectedCategoryIdsPos.clear();
            updateCatPosSelectionUI();
        });
    });

    $('#btnDisableSelectedCategories').on('click', function() {
        if (!selectedCategoryIdsPos.size) return;
        const btn = $(this);
        btn.prop('disabled', true);
        submitCategoryPosToggle({ category_ids: Array.from(selectedCategoryIdsPos), enabled: 0 }, function() {
            btn.prop('disabled', false);
            selectedCategoryIdsPos.clear();
            updateCatPosSelectionUI();
        });
    });

    // Handle individual row checkbox change
    $('#itemsTable').on('change', '.item-select-cb', function() {
        if (this.checked) {
            selectedItemIds.add(this.value);
        } else {
            selectedItemIds.delete(this.value);
        }
        updateSelectionUI();
    });

    // Handle "Select All" checkbox on current page
    $('#selectAllItems').on('change', function() {
        const isChecked = this.checked;
        $('.item-select-cb').each(function() {
            $(this).prop('checked', isChecked);
            if (isChecked) {
                selectedItemIds.add(this.value);
            } else {
                selectedItemIds.delete(this.value);
            }
        });
        updateSelectionUI();
    });

    // Clear selection
    $('#btnClearSelection').on('click', function() {
        selectedItemIds.clear();
        $('.item-select-cb').prop('checked', false);
        updateSelectionUI();
    });

    // Submit bulk assign unit form
    $('#bulkAssignUnitForm').on('submit', function(e) {
        e.preventDefault();

        if (selectedItemIds.size === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Products Selected',
                text: 'Please select at least one product to assign a unit.',
                background: '#161b22',
                color: '#e6edf3'
            });
            return;
        }

        const unitId = $('#bulk_unit_id').val();
        if (!unitId) {
            Swal.fire({
                icon: 'warning',
                title: 'Select Unit',
                text: 'Please choose a measurement unit.',
                background: '#161b22',
                color: '#e6edf3'
            });
            return;
        }

        const btn = $('#btnSubmitBulkAssign');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Applying...');

        $.ajax({
            url: '{{ route("items.bulk-assign-unit") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                item_ids: Array.from(selectedItemIds),
                unit_id: unitId
            },
            success: function(res) {
                btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i> Apply Unit');
                $('#bulkAssignUnitModal').modal('hide');

                selectedItemIds.clear();
                updateSelectionUI();
                table.ajax.reload(null, false);

                Swal.fire({
                    icon: 'success',
                    title: 'Unit Assigned!',
                    text: res.message || 'Products updated successfully.',
                    timer: 2000,
                    showConfirmButton: false,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i> Apply Unit');
                const msg = xhr.responseJSON && xhr.responseJSON.message 
                    ? xhr.responseJSON.message 
                    : 'Failed to assign unit. Please try again.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    background: '#161b22',
                    color: '#e6edf3'
                });
            }
        });
    });

    let lastViewedItem = null;

    function escItem(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    function openItemEditModal(data) {
        $('#itemModalTitleText').text('Edit Product');
        $('#btnSaveItemText').text('Update Product');
        $('#itemFormMethod').val('PUT');
        $('#itemFormModalTag').val('edit_item');
        $('#itemFormActionMirror').val(data.updateUrl);
        $('#addItemForm').attr('action', data.updateUrl);

        $('#itemInputName').val(data.name || '');
        $('#itemInputCategory').val(data.categoryId || '').trigger('change');
        $('#itemInputUnit').val(data.unitId || '').trigger('change');
        $('#itemInputBrand').val(data.brand || '');
        $('#itemInputModel').val(data.model || '');
        $('#itemInputWarranty').val(data.warranty || '');
        $('#itemInputSpec').val(data.spec || '');
        $('#itemInputIsPosComponent').prop('checked', Boolean(Number(data.isPosComponent)));
        $('#itemInputImage').val('');

        if (data.imageUrl) {
            $('#editItemCurrentImage').attr('src', data.imageUrl);
            $('#editItemCurrentImageWrap').removeClass('d-none');
        } else {
            $('#editItemCurrentImageWrap').addClass('d-none');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('addItemModal')).show();
    }

    $('#btnNewItem').on('click', function() {
        const form = document.getElementById('addItemForm');
        if (form) form.reset();
        $('#itemModalTitleText').text('New Product');
        $('#btnSaveItemText').text('Save Product');
        $('#itemFormMethod').val('POST');
        $('#itemFormModalTag').val('add_item');
        $('#itemFormActionMirror').val('');
        $('#addItemForm').attr('action', '{{ route("items.store") }}');
        $('#itemInputName, #itemInputBrand, #itemInputModel, #itemInputWarranty, #itemInputSpec, #itemInputImage').val('');
        $('#itemInputCategory').val('').trigger('change');
        const defaultUnitVal = $('#itemInputUnit option[data-is-default="1"]').val() || '';
        $('#itemInputUnit').val(defaultUnitVal).trigger('change');
        $('#itemInputIsPosComponent').prop('checked', false);
        $('#editItemCurrentImageWrap').addClass('d-none');
    });

    $('#itemInputCategory').on('change', function() {
        if ($('#itemFormMethod').val() === 'POST') {
            const isCatComp = $(this).find(':selected').data('is-pos-component');
            $('#itemInputIsPosComponent').prop('checked', Boolean(Number(isCatComp)));
        }
    });

    $(document).on('click', '.btn-edit-item', function() {
        const btn = $(this);
        openItemEditModal({
            name: btn.data('name'),
            categoryId: btn.data('category-id'),
            unitId: btn.data('unit-id'),
            brand: btn.data('brand'),
            model: btn.data('model'),
            warranty: btn.data('warranty'),
            spec: btn.data('spec'),
            isPosComponent: btn.data('is-pos-component'),
            imageUrl: btn.data('image-url'),
            updateUrl: btn.data('update-url')
        });
    });

    $(document).on('click', '.btn-view-item', function() {
        const url = $(this).data('show-url');
        $('#viewItemTitle').text('Product Details');
        $('#viewItemBody').html('<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading product details...</div>');
        $('#btnViewItemFullPage').attr('href', url);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('viewItemModal')).show();

        $.getJSON(url).done(function(res) {
            lastViewedItem = {
                name: res.item_name,
                categoryId: res.category_id,
                unitId: res.unit_id,
                brand: res.brand,
                model: res.model,
                warranty: res.warranty_period,
                spec: res.specification,
                isPosComponent: res.is_pos_component ? 1 : 0,
                imageUrl: res.image_url,
                updateUrl: res.update_url
            };
            $('#viewItemTitle').text(res.item_name);

            const imgHtml = res.image_url
                ? `<div class="text-center mb-3"><img src="${escItem(res.image_url)}" alt="${escItem(res.item_name)}" class="rounded border p-1" style="max-height:150px;object-fit:contain;cursor:pointer;" onclick="if(typeof zoomProductImage==='function') zoomProductImage('${escItem(res.image_url)}', '${escItem(res.item_name)}')"></div>`
                : `<div class="text-center mb-3 py-3 bg-light rounded border text-muted"><i class="bi bi-image fs-3 d-block"></i><small>No image</small></div>`;

            let mainRows = '';
            if (res.main_stocks && res.main_stocks.length) {
                res.main_stocks.forEach(function(ms) {
                    mainRows += `<tr>
                        <td>TZS ${Number(ms.buying_price).toLocaleString()}</td>
                        <td>TZS ${Number(ms.selling_price).toLocaleString()}</td>
                        <td>${ms.stocked_quantity}</td>
                        <td><strong style="color:${ms.remaining_quantity > 0 ? '#16a34a' : '#dc2626'}">${ms.remaining_quantity}</strong></td>
                        <td class="text-muted">${escItem(ms.date_received)}</td>
                    </tr>`;
                });
            } else {
                mainRows = '<tr><td colspan="5" class="text-center text-muted py-2">Not in main store</td></tr>';
            }

            let shopRows = '';
            if (res.shop_stocks && res.shop_stocks.length) {
                res.shop_stocks.forEach(function(ss) {
                    shopRows += `<tr>
                        <td>${escItem(ss.shop_name)}</td>
                        <td>${ss.quantity}</td>
                        <td><strong style="color:${ss.is_low ? '#dc2626' : '#16a34a'}">${ss.remaining_quantity}</strong></td>
                        <td>TZS ${Number(ss.selling_price).toLocaleString()}</td>
                    </tr>`;
                });
            } else {
                shopRows = '<tr><td colspan="4" class="text-center text-muted py-2">Not in any shop yet</td></tr>';
            }

            $('#viewItemBody').html(`
                <div class="row g-3">
                    <div class="col-md-5">
                        ${imgHtml}
                        <table class="table table-borderless table-sm mb-0" style="font-size:.82rem;">
                            <tr><th class="text-muted" style="width:40%;">Category</th><td class="fw-600">${escItem(res.category_name)}</td></tr>
                            <tr><th class="text-muted">Unit</th><td>${escItem(res.unit_name)}</td></tr>
                            <tr><th class="text-muted">Brand</th><td>${escItem(res.brand || '—')}</td></tr>
                            <tr><th class="text-muted">Model</th><td>${escItem(res.model || '—')}</td></tr>
                            <tr><th class="text-muted">Warranty</th><td>${escItem(res.warranty_period || '—')}</td></tr>
                            <tr><th class="text-muted">POS Component</th><td>${res.is_pos_component ? '<span class="badge" style="background:rgba(63,185,80,.15);color:#3fb950;">Visible on POS</span>' : '<span class="badge" style="background:rgba(148,163,184,.15);color:#94a3b8;">Hidden</span>'}</td></tr>
                            <tr><th class="text-muted">Specs</th><td style="white-space:pre-wrap;">${escItem(res.specification || '—')}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-7">
                        <div class="fw-700 small text-uppercase text-muted mb-2"><i class="bi bi-building me-1 text-warning"></i>Main Store Stock</div>
                        <div class="table-responsive border rounded mb-3">
                            <table class="table table-sm mb-0" style="font-size:.78rem;">
                                <thead class="table-light"><tr><th>Buy</th><th>Sell</th><th>Stocked</th><th>Rem</th><th>Date</th></tr></thead>
                                <tbody>${mainRows}</tbody>
                            </table>
                        </div>
                        <div class="fw-700 small text-uppercase text-muted mb-2"><i class="bi bi-shop me-1 text-success"></i>Shop Stock</div>
                        <div class="table-responsive border rounded">
                            <table class="table table-sm mb-0" style="font-size:.78rem;">
                                <thead class="table-light"><tr><th>Shop</th><th>Qty</th><th>Rem</th><th>Sell Price</th></tr></thead>
                                <tbody>${shopRows}</tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `);
        }).fail(function() {
            $('#viewItemBody').html('<div class="alert alert-danger mb-0">Failed to load product details.</div>');
        });
    });

    $('#btnViewItemToEdit').on('click', function() {
        if (!lastViewedItem) return;
        bootstrap.Modal.getInstance(document.getElementById('viewItemModal'))?.hide();
        openItemEditModal(lastViewedItem);
    });

    @if($itemModalErr)
        bootstrap.Modal.getOrCreateInstance(document.getElementById('addItemModal')).show();
    @endif
});
</script>
@endpush
