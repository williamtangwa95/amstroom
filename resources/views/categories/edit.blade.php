@extends('layouts.app')
@section('title', 'Edit Category')
@section('page-title', 'Edit Category')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('categories.index') }}">Categories</a></li>
<li class="breadcrumb-item active">Edit</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-pencil me-2" style="color:#e94560;"></i>Edit: {{ $category->category_name }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('categories.update', $category) }}">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" name="category_name" class="form-control" value="{{ old('category_name', $category->category_name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $category->description) }}</textarea>
                    </div>
                    <div class="mb-3 p-3 rounded d-flex align-items-center justify-content-between gap-3" style="background:rgba(63,185,80,.06); border:1px solid rgba(63,185,80,.22);">
                        <div>
                            <div class="fw-600 small">Visible on POS Added Components</div>
                            <div class="text-muted" style="font-size:.75rem;">Updating this applies to all products in this category across all shops.</div>
                        </div>
                        <div class="form-check form-switch mb-0 flex-shrink-0">
                            <input type="hidden" name="is_pos_component" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_pos_component" value="1" {{ old('is_pos_component', $category->is_pos_component) ? 'checked' : '' }} style="cursor:pointer;width:38px;height:20px;">
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-accent"><i class="bi bi-check-circle me-1"></i>Update</button>
                        <a href="{{ route('categories.index') }}" class="btn btn-outline-custom">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
