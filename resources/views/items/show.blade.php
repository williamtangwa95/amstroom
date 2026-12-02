@extends('layouts.app')
@section('title', $item->item_name)
@section('page-title', $item->item_name)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('items.index') }}">Products</a></li>
<li class="breadcrumb-item active">{{ $item->item_name }}</li>
@endsection
@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle-fill me-2" style="color:#58a6ff;"></i>Product Details</div>
            <div class="card-body">
                @if($item->image_path)
                    <div class="text-center mb-3">
                        <div class="product-img-wrapper overflow-hidden rounded position-relative d-inline-block" style="max-height: 200px; cursor: pointer; border: 1px solid var(--card-border);" onclick="zoomProductImage('{{ asset('media/' . $item->image_path) }}', '{{ e($item->item_name) }}')" title="Click to zoom image">
                            <img src="{{ asset('media/' . $item->image_path) }}" alt="{{ $item->item_name }}" class="img-fluid rounded product-img-thumb p-1" style="max-height: 190px; object-fit: contain; transition: transform 0.25s ease;">
                            <div class="img-zoom-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0, 0, 0, 0.4); opacity: 0; transition: opacity 0.2s ease;">
                                <i class="bi bi-zoom-in text-white fs-3"></i>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center mb-3 py-4 bg-light rounded border text-muted">
                        <i class="bi bi-image fs-1 d-block mb-1" style="color: var(--text-secondary);"></i>
                        <small class="text-secondary">No image uploaded</small>
                    </div>
                @endif

                <table class="table table-borderless mb-0" style="font-size:.83rem;">
                    <tr><th style="color:var(--text-secondary);width:40%;">Category</th><td>{{ $item->category->category_name }}</td></tr>
                    <tr><th style="color:var(--text-secondary);">Brand</th><td>{{ $item->brand ?: '—' }}</td></tr>
                    <tr><th style="color:var(--text-secondary);">Model</th><td>{{ $item->model ?: '—' }}</td></tr>
                    <tr><th style="color:var(--text-secondary);">Warranty</th><td>{{ $item->warranty_period ?: '—' }}</td></tr>
                    <tr>
                        <th style="color:var(--text-secondary);">POS Component</th>
                        <td>
                            @if($item->is_pos_component)
                                <span class="badge" style="background:rgba(63,185,80,.15);color:#3fb950;">Visible on POS</span>
                            @else
                                <span class="badge" style="background:rgba(148,163,184,.15);color:#94a3b8;">Hidden</span>
                            @endif
                        </td>
                    </tr>
                    <tr><th style="color:var(--text-secondary);">Specs</th><td style="white-space:pre-wrap;">{{ $item->specification ?: '—' }}</td></tr>
                </table>
                <div class="d-flex gap-2 mt-3">
                    <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-accent">Edit</a>
                    <a href="{{ route('items.index') }}" class="btn btn-sm btn-outline-custom">Back</a>
                </div>

                <form method="POST" action="{{ route('items.upload-image', $item) }}" enctype="multipart/form-data" class="mt-3 pt-3 border-top">
                    @csrf
                    <label class="form-label fw-600 small">Upload/Change Photo (Max {{ \App\Models\Setting::get('max_upload_size_mb', 5) }}MB)</label>
                    <div class="input-group input-group-sm">
                        <input type="file" name="image" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif" required>

                        <button type="submit" class="btn btn-accent">Upload</button>
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">JPEG, PNG, GIF, WebP. Max {{ \App\Models\Setting::get('max_upload_size_mb', 5) }}MB.</small>

                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-building-fill me-2" style="color:#d29922;"></i>Main Store Stock</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Buy Price</th><th>Sell Price</th><th>Stocked</th><th>Remaining</th><th>Date</th></tr></thead>
                    <tbody>
                    @forelse($item->mainStocks as $ms)
                    <tr>
                        <td style="font-size:.82rem;">TZS {{ number_format($ms->buying_price, 0) }}</td>
                        <td style="font-size:.82rem;">TZS {{ number_format($ms->selling_price, 0) }}</td>
                        <td style="font-size:.82rem;">{{ $ms->stocked_quantity }}</td>
                        <td><strong style="color:{{ $ms->remaining_quantity > 0 ? '#3fb950' : '#e94560' }};">{{ $ms->remaining_quantity }}</strong></td>
                        <td style="font-size:.75rem;color:var(--text-secondary);">{{ $ms->date_received->format('M d, Y') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-3" style="color:var(--text-secondary);">Not in main store</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><i class="bi bi-layers-fill me-2" style="color:#3fb950;"></i>Shop Stock</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Shop</th><th>Qty</th><th>Remaining</th><th>Sell Price</th></tr></thead>
                    <tbody>
                    @forelse($item->shopStocks as $ss)
                    <tr>
                        <td style="font-size:.82rem;">{{ $ss->shop->shop_name }}</td>
                        <td style="font-size:.82rem;">{{ $ss->quantity }}</td>
                        <td><strong style="color:{{ $ss->isLowStock() ? '#e94560' : '#3fb950' }};">{{ $ss->remaining_quantity }}</strong></td>
                        <td style="font-size:.82rem;">TZS {{ number_format($ss->selling_price, 0) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-3" style="color:var(--text-secondary);">Not in any shop yet</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
