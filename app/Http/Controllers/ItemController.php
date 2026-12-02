<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use App\Helpers\ImageCompressor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ItemController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_admin_category', false)
            ->withCount([
                'items as total_items_count' => fn ($q) => $q->where('is_admin_item', false),
                'items as pos_component_items_count' => fn ($q) => $q->where('is_admin_item', false)->where('is_pos_component', true),
            ])
            ->orderBy('category_name')
            ->get();
        $units = Unit::orderBy('name')->get();
        return view('items.index', compact('categories', 'units'));
    }

    public function data(Request $request)
    {
        $query = Item::query()->where('is_admin_item', false);

        $recordsTotal = (clone $query)->count();

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('pos_component') && in_array((string) $request->input('pos_component'), ['0', '1'], true)) {
            $query->where('is_pos_component', $request->input('pos_component') === '1');
        }

        $searchValue = trim($request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $q->orWhere('item_name', 'like', "%{$searchValue}%")
                  ->orWhere('specification', 'like', "%{$searchValue}%")
                  ->orWhere('brand', 'like', "%{$searchValue}%")
                  ->orWhere('model', 'like', "%{$searchValue}%")
                  ->orWhere('warranty_period', 'like', "%{$searchValue}%")
                  ->orWhereHas('category', function ($cq) use ($searchValue) {
                      $cq->where('category_name', 'like', "%{$searchValue}%");
                  });
            });
        }

        $recordsFiltered = (clone $query)->count();

        $start = max(0, (int) $request->input('start', 0));
        $allowedLengths = [10, 25, 50, 100];
        $requestedLength = (int) $request->input('length', 10);
        $length = in_array($requestedLength, $allowedLengths, true) ? $requestedLength : 10;

        $items = $query->with(['category', 'unit', 'mainStocks', 'shopStocks.shop'])
            ->orderBy('id', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        $data = [];
        foreach ($items as $index => $item) {
            $iteration = $start + $index + 1;
            $stock = $item->mainStocks->sum('remaining_quantity');
            $stockHtml = '<span style="font-weight:700;color:' . ($stock > 0 ? '#3fb950' : '#e94560') . ';">' . $stock . '</span> <small style="color:var(--text-secondary);font-size:0.72rem;">' . e($item->unit_symbol) . '</small>';
            $categoryName = e($item->category ? $item->category->category_name : '—');
            $categoryHtml = '<span style="display:inline-block;background:rgba(188,140,255,.12);color:#bc8cff;padding:.2rem .5rem;border-radius:6px;font-size:.72rem;font-weight:600;line-height:1.25;">' . $categoryName . '</span>';
            $unitHtml = '<span class="badge" style="background:rgba(88,166,255,.12);color:#58a6ff;font-size:.73rem;font-weight:600;">' . e($item->unit_symbol) . '</span>';
            
            $imageHtml = $item->image_path
                ? '<div class="product-img-wrapper overflow-hidden rounded position-relative" style="width: 36px; height: 36px; flex-shrink: 0; cursor: pointer; border: 1px solid var(--card-border);" onclick="zoomProductImage(\'' . asset('media/' . $item->image_path) . '\', \'' . addslashes(e($item->item_name)) . '\')" title="Click to zoom image">
                    <img src="' . asset('media/' . $item->image_path) . '" alt="' . e($item->item_name) . '" class="product-img-thumb w-100 h-100" style="object-fit: cover; transition: transform 0.25s ease;">
                    <div class="img-zoom-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0, 0, 0, 0.45); opacity: 0; transition: opacity 0.2s ease;">
                        <i class="bi bi-zoom-in text-white fs-6"></i>
                    </div>
                </div>'
                : '<div class="rounded d-flex align-items-center justify-content-center bg-light text-muted" style="width:36px;height:36px;border:1px solid var(--card-border);flex-shrink:0;"><i class="bi bi-image" style="font-size:0.8rem;"></i></div>';

            $productHtml = '<div class="d-flex align-items-center gap-2">' . $imageHtml . '<div>';
            $productHtml .= '<div style="font-weight:600;font-size:.85rem;">' . e($item->item_name) . '</div>';
            if ($item->specification) {
                $productHtml .= '<div style="font-size:.7rem;color:var(--text-secondary);">' . e(\Illuminate\Support\Str::limit($item->specification, 50)) . '</div>';
            }
            $productHtml .= '</div></div>';

            $brandModel = e($item->brand ?: '');
            if ($item->model) {
                $brandModel .= ($brandModel ? ' / ' : '') . e($item->model);
            }
            if (!$brandModel) {
                $brandModel = '—';
            }

            $shopRemaining = (int) $item->shopStocks->sum('remaining_quantity');
            $shopTotal = (int) $item->shopStocks->sum('quantity');

            $shopBreakdowns = [];
            foreach ($item->shopStocks as $ss) {
                $shopName = $ss->shop?->shop_name ?? ('Shop #' . $ss->shop_id);
                $shopBreakdowns[] = $shopName . ': ' . $ss->remaining_quantity . '/' . $ss->quantity;
            }
            $shopBadgeTitle = $shopRemaining . ' in stock / ' . $shopTotal . ' total';
            if (!empty($shopBreakdowns)) {
                $shopBadgeTitle .= ' (' . implode(', ', $shopBreakdowns) . ')';
            }

            if ($shopTotal === 0) {
                $shopStockHtml = '<span style="display:inline-block;white-space:nowrap;background:rgba(148,163,184,.12);color:#94a3b8;padding:.2rem .48rem;border-radius:6px;font-size:.72rem;font-weight:600;line-height:1.25;" title="Not stocked in any shop">0 / 0</span>';
            } elseif ($shopRemaining > 0) {
                $shopStockHtml = '<span style="display:inline-block;white-space:nowrap;background:rgba(88,166,255,.12);color:#58a6ff;padding:.2rem .48rem;border-radius:6px;font-size:.72rem;font-weight:600;line-height:1.25;" title="' . e($shopBadgeTitle) . '">'
                    . e($shopRemaining . ' avail / ' . $shopTotal) . '</span>';
            } else {
                $shopStockHtml = '<span style="display:inline-block;white-space:nowrap;background:rgba(233,69,96,.12);color:#e94560;padding:.2rem .48rem;border-radius:6px;font-size:.72rem;font-weight:600;line-height:1.25;" title="' . e($shopBadgeTitle) . '">'
                    . e('0 avail / ' . $shopTotal) . '</span>';
            }

            $hasMainStock = ($item->mainStocks->sum('stocked_quantity') > 0 || $item->mainStocks->sum('remaining_quantity') > 0);
            $hasShopStock = ($shopTotal > 0);
            $isDeleteDisabled = $hasMainStock || $hasShopStock;

            $imageUrl = $item->image_path ? asset('media/' . $item->image_path) : '';

            $actions = '<div class="items-row-actions">
                <button type="button" class="btn btn-xs btn-outline-custom btn-view-item"
                    data-show-url="' . route('items.show', $item) . '"
                    title="View"><i class="bi bi-eye"></i></button>
                <button type="button" class="btn btn-xs btn-outline-custom btn-edit-item"
                    data-id="' . $item->id . '"
                    data-name="' . e($item->item_name) . '"
                    data-category-id="' . ($item->category_id ?? '') . '"
                    data-unit-id="' . ($item->unit_id ?? '') . '"
                    data-brand="' . e($item->brand ?? '') . '"
                    data-model="' . e($item->model ?? '') . '"
                    data-warranty="' . e($item->warranty_period ?? '') . '"
                    data-spec="' . e($item->specification ?? '') . '"
                    data-is-pos-component="' . ($item->is_pos_component ? '1' : '0') . '"
                    data-image-url="' . e($imageUrl) . '"
                    data-update-url="' . route('items.update', $item) . '"
                    title="Edit"><i class="bi bi-pencil"></i></button>';

            if ($isDeleteDisabled) {
                $disabledTitle = 'Cannot delete: product ';
                if ($hasMainStock && $hasShopStock) {
                    $disabledTitle .= 'has main store stock and has shop stock (' . $shopRemaining . '/' . $shopTotal . ')';
                } elseif ($hasMainStock) {
                    $disabledTitle .= 'has main store stock';
                } else {
                    $disabledTitle .= 'has shop stock (' . $shopRemaining . '/' . $shopTotal . ')';
                }

                $actions .= '
                <button type="button" class="btn btn-xs btn-outline-custom disabled" disabled
                    title="' . e($disabledTitle) . '"
                    style="opacity: 0.35; cursor: not-allowed; pointer-events: auto;">
                    <i class="bi bi-trash text-muted"></i>
                </button>';
            } else {
                $actions .= '
                <form method="POST" action="' . route('items.destroy', $item) . '" id="del-item-' . $item->id . '" class="d-inline m-0">
                    ' . csrf_field() . method_field('DELETE') . '
                    <button type="button" class="btn btn-xs btn-outline-custom"
                        data-confirm="Delete this product?"
                        data-form="del-item-' . $item->id . '">
                        <i class="bi bi-trash" style="color:#e94560;"></i>
                    </button>
                </form>';
            }

            $actions .= '</div>';

            $isPosComp = (bool) $item->is_pos_component;
            $posCompChecked = $isPosComp ? 'checked' : '';
            $posCompBadge = $isPosComp
                ? '<span class="pos-comp-status-badge badge" style="background:rgba(63,185,80,.15);color:#3fb950;font-size:.66rem;">Visible</span>'
                : '<span class="pos-comp-status-badge badge" style="background:rgba(148,163,184,.12);color:#94a3b8;font-size:.66rem;">Hidden</span>';
            $posComponentHtml = '<div class="d-inline-flex align-items-center justify-content-center gap-1">'
                . '<div class="form-check form-switch items-pos-switch" title="Allow this product to appear in POS Added Components across all shops (when in stock)">'
                . '<input class="form-check-input toggle-pos-component-cb" type="checkbox" role="switch" data-id="' . $item->id . '" data-url="' . route('items.toggle-pos-component', $item) . '" ' . $posCompChecked . '>'
                . '</div>'
                . $posCompBadge
                . '</div>';

            $data[] = [
                'id' => $item->id,
                'checkbox' => '<input type="checkbox" class="form-check-input item-select-cb" value="' . $item->id . '">',
                'no' => $iteration,
                'product' => $productHtml,
                'category' => $categoryHtml,
                'unit' => $unitHtml,
                'brand_model' => $brandModel,
                'warranty' => e($item->warranty_period ?: '—'),
                'main_stock' => $stockHtml,
                'shop_stock' => $shopStockHtml,
                'pos_component' => $posComponentHtml,
                'actions' => $actions,
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function bulkAssignUnit(Request $request)
    {
        $request->validate([
            'item_ids'   => 'required|array|min:1',
            'item_ids.*' => 'required|integer|exists:items,id',
            'unit_id'    => 'required|exists:units,id',
        ]);

        $unit = Unit::findOrFail($request->unit_id);
        $count = Item::whereIn('id', $request->item_ids)->update(['unit_id' => $unit->id]);

        return response()->json([
            'success' => true,
            'message' => "Successfully assigned unit '{$unit->name} ({$unit->symbol})' to {$count} product(s).",
            'count'   => $count,
        ]);
    }

    public function togglePosComponent(Request $request, Item $item)
    {
        if ($item->is_admin_item) {
            return response()->json(['success' => false, 'message' => 'Unauthorized item.'], 403);
        }

        $request->validate([
            'enabled' => 'required|boolean',
        ]);

        $enabled = $request->boolean('enabled');
        $item->update(['is_pos_component' => $enabled]);

        return response()->json([
            'success' => true,
            'enabled' => (bool) $item->is_pos_component,
            'message' => $enabled
                ? "\"{$item->item_name}\" is now visible on POS Added Components across all shops."
                : "\"{$item->item_name}\" is now hidden from POS Added Components.",
        ]);
    }

    public function bulkTogglePosComponent(Request $request)
    {
        $request->validate([
            'item_ids'   => 'required|array|min:1',
            'item_ids.*' => 'required|integer|exists:items,id',
            'enabled'    => 'required|boolean',
        ]);

        $enabled = $request->boolean('enabled');
        $count = Item::whereIn('id', $request->item_ids)
            ->where('is_admin_item', false)
            ->update(['is_pos_component' => $enabled]);

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
            'count'   => $count,
            'message' => $enabled
                ? "Enabled {$count} product(s) to appear in POS Added Components across all shops."
                : "Hidden {$count} product(s) from POS Added Components across all shops.",
        ]);
    }

    public function categoryPosComponents()
    {
        $categories = Category::where('is_admin_category', false)
            ->withCount([
                'items as total_items' => fn ($q) => $q->where('is_admin_item', false),
                'items as enabled_items' => fn ($q) => $q->where('is_admin_item', false)->where('is_pos_component', true),
            ])
            ->orderBy('category_name')
            ->get()
            ->map(fn ($c) => [
                'id'               => $c->id,
                'category_name'    => $c->category_name,
                'is_pos_component' => (bool) $c->is_pos_component,
                'total_items'      => (int) $c->total_items,
                'enabled_items'    => (int) $c->enabled_items,
            ]);

        return response()->json([
            'success'    => true,
            'categories' => $categories,
        ]);
    }

    public function toggleCategoryPosComponent(Request $request)
    {
        $request->validate([
            'category_id'    => 'nullable|integer|exists:categories,id',
            'category_ids'   => 'nullable|array|min:1',
            'category_ids.*' => 'integer|exists:categories,id',
            'enabled'        => 'required|boolean',
        ]);

        $categoryIds = collect($request->input('category_ids', []))
            ->when($request->filled('category_id'), fn ($c) => $c->push((int) $request->input('category_id')))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($categoryIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one category.',
            ], 422);
        }

        $enabled = $request->boolean('enabled');
        $affectedItems = 0;

        DB::transaction(function () use ($categoryIds, $enabled, &$affectedItems) {
            Category::whereIn('id', $categoryIds)->update(['is_pos_component' => $enabled]);
            $affectedItems = Item::whereIn('category_id', $categoryIds)->update(['is_pos_component' => $enabled]);
        });

        $catNames = Category::whereIn('id', $categoryIds)->pluck('category_name')->implode(', ');

        return response()->json([
            'success'        => true,
            'enabled'        => $enabled,
            'affected_items' => $affectedItems,
            'message'        => $enabled
                ? "Enabled {$affectedItems} product(s) in ({$catNames}) to appear in POS Added Components across all shops."
                : "Hidden {$affectedItems} product(s) in ({$catNames}) from POS Added Components across all shops.",
        ]);
    }

    public function create()
    {
        $categories = Category::where('is_admin_category', false)->orderBy('category_name')->get();
        $units = Unit::orderBy('name')->get();
        return view('items.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'item_name'      => 'required|string|max:150',
            'category_id'    => 'required|exists:categories,id',
            'unit_id'        => 'nullable|exists:units,id',
            'specification'  => 'nullable|string',
            'brand'          => 'nullable|string|max:100',
            'model'          => 'nullable|string|max:100',
            'warranty_period'=> 'nullable|string|max:50',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:15360',
        ]);

        $data = $request->only(
            'item_name', 'category_id', 'unit_id', 'specification', 'brand', 'model', 'warranty_period'
        );

        if ($request->has('is_pos_component')) {
            $data['is_pos_component'] = $request->boolean('is_pos_component');
        } else {
            $category = Category::find($data['category_id']);
            $data['is_pos_component'] = (bool) ($category?->is_pos_component ?? false);
        }

        if ($request->hasFile('image')) {
            $data['image_path'] = ImageCompressor::compressAndStore($request->file('image'), 'items', 'public', 1200, 80);
        }

        Item::create($data);

        return redirect()->route('items.index')
            ->with('success', 'Item registered successfully.');
    }

    public function show(Request $request, Item $item)
    {
        $item->load('category', 'unit', 'mainStocks', 'shopStocks.shop', 'components.childItem');

        if ($request->expectsJson()) {
            return response()->json([
                'id'              => $item->id,
                'item_name'       => $item->item_name,
                'category_id'     => $item->category_id,
                'category_name'   => $item->category?->category_name ?? '—',
                'unit_id'         => $item->unit_id,
                'unit_name'       => $item->unit ? ($item->unit->name . ' (' . $item->unit->symbol . ')') : ($item->unit_symbol ?: 'pc'),
                'unit_symbol'     => $item->unit_symbol ?: 'pc',
                'brand'           => $item->brand ?: '',
                'model'           => $item->model ?: '',
                'warranty_period' => $item->warranty_period ?: '',
                'specification'   => $item->specification ?: '',
                'is_pos_component' => (bool) $item->is_pos_component,
                'image_url'       => $item->image_path ? asset('media/' . $item->image_path) : null,
                'full_url'        => route('items.show', $item),
                'update_url'      => route('items.update', $item),
                'main_stocks'     => $item->mainStocks->map(fn ($ms) => [
                    'buying_price'       => (float) $ms->buying_price,
                    'selling_price'      => (float) $ms->selling_price,
                    'stocked_quantity'   => (int) $ms->stocked_quantity,
                    'remaining_quantity' => (int) $ms->remaining_quantity,
                    'date_received'      => $ms->date_received ? $ms->date_received->format('M d, Y') : '—',
                ])->values(),
                'shop_stocks'     => $item->shopStocks->map(fn ($ss) => [
                    'shop_name'          => $ss->shop?->shop_name ?? ('Shop #' . $ss->shop_id),
                    'quantity'           => (int) $ss->quantity,
                    'remaining_quantity' => (int) $ss->remaining_quantity,
                    'selling_price'      => (float) $ss->selling_price,
                    'is_low'             => $ss->isLowStock(),
                ])->values(),
            ]);
        }

        $currentComponentsIds = $item->components->pluck('component_item_id')->toArray();
        $allItems = Item::where('is_admin_item', false)
            ->where('id', '!=', $item->id)
            ->whereNotIn('id', $currentComponentsIds)
            ->orderBy('item_name')
            ->get();

        return view('items.show', compact('item', 'allItems'));
    }

    public function edit(Item $item)
    {
        $categories = Category::where('is_admin_category', false)->orderBy('category_name')->get();
        $units = Unit::orderBy('name')->get();
        return view('items.edit', compact('item', 'categories', 'units'));
    }

    public function update(Request $request, Item $item)
    {
        $request->validate([
            'item_name'      => 'required|string|max:150',
            'category_id'    => 'required|exists:categories,id',
            'unit_id'        => 'nullable|exists:units,id',
            'specification'  => 'nullable|string',
            'brand'          => 'nullable|string|max:100',
            'model'          => 'nullable|string|max:100',
            'warranty_period'=> 'nullable|string|max:50',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:15360',
        ]);

        $data = $request->only(
            'item_name', 'category_id', 'unit_id', 'specification', 'brand', 'model', 'warranty_period'
        );

        if ($request->has('is_pos_component')) {
            $data['is_pos_component'] = $request->boolean('is_pos_component');
        }

        if ($request->hasFile('image')) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $data['image_path'] = ImageCompressor::compressAndStore($request->file('image'), 'items', 'public', 1200, 80);
        }

        $item->update($data);

        return redirect()->route('items.index')
            ->with('success', 'Item updated successfully.');
    }

    public function destroy(Item $item)
    {
        $mainStockTotal = (int) $item->mainStocks()->sum('stocked_quantity');
        $mainStockRemaining = (int) $item->mainStocks()->sum('remaining_quantity');
        $hasMainStock = ($mainStockTotal > 0 || $mainStockRemaining > 0);

        $shopTotal = (int) $item->shopStocks()->sum('quantity');
        $shopRemaining = (int) $item->shopStocks()->sum('remaining_quantity');
        $hasShopStock = ($shopTotal > 0);

        if ($hasMainStock || $hasShopStock) {
            $reasons = [];
            if ($hasMainStock) {
                $reasons[] = 'stock in the main store';
            }
            if ($hasShopStock) {
                $reasons[] = 'stock in shop branches (' . $shopRemaining . '/' . $shopTotal . ')';
            }

            $msg = 'Cannot delete "' . $item->item_name . '" because it has ' . implode(' and ', $reasons) . '.';

            if (request()->wantsJson() || request()->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('items.index')->with('error', $msg);
        }

        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }
        $item->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Item deleted successfully.']);
        }

        return redirect()->route('items.index')
            ->with('success', 'Item deleted successfully.');
    }

    public function uploadImage(Request $request, Item $item)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:15360',
        ]);

        if ($request->hasFile('image')) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $path = ImageCompressor::compressAndStore($request->file('image'), 'items', 'public', 1200, 80);
            $item->update(['image_path' => $path]);

            return back()->with('success', 'Product image uploaded successfully.');
        }

        return back()->with('error', 'Failed to upload image.');
    }

    public function addComponent(Request $request, Item $item)
    {
        $request->validate([
            'component_item_id' => 'required|exists:items,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $componentId = $request->component_item_id;
        if ($componentId == $item->id) {
            return back()->with('error', 'An item cannot be a component of itself.');
        }

        $exists = \App\Models\ItemComponent::where('parent_item_id', $item->id)
            ->where('component_item_id', $componentId)
            ->exists();

        if ($exists) {
            return back()->with('error', 'This item is already a component.');
        }

        \App\Models\ItemComponent::create([
            'parent_item_id' => $item->id,
            'component_item_id' => $componentId,
            'quantity' => $request->quantity,
        ]);

        return back()->with('success', 'Component added successfully.');
    }

    public function removeComponent(Item $item, \App\Models\ItemComponent $component)
    {
        if ($component->parent_item_id !== $item->id) {
            abort(403, 'Unauthorized component deletion.');
        }

        $component->delete();

        return back()->with('success', 'Component removed successfully.');
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [
            'Product Name',
            'Category Name',
            'Brand',
            'Model',
            'Specification',
            'Warranty Period'
        ];
        
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }
        
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        
        $sample = [
            'Wireless Mouse M170',
            'Computer Accessories',
            'Logitech',
            'M170',
            '2.4GHz wireless, 10m range, USB nano receiver',
            '1 Year'
        ];
        foreach ($sample as $colIndex => $val) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '2', $val);
        }
        
        foreach (range(1, 6) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        
        $writer = new Xlsx($spreadsheet);
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, 'product_import_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $file = $request->file('excel_file');
        
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to read spreadsheet file. Please make sure the format is valid.');
        }

        if (count($rows) <= 1) {
            return back()->with('error', 'The spreadsheet does not contain any data rows.');
        }

        $headers = array_map(function($h) {
            return strtolower(trim($h));
        }, $rows[0]);

        $headerMap = [
            'item_name' => ['product name', 'item name', 'product_name', 'item_name', 'name', 'product', 'item'],
            'category_name' => ['category name', 'category', 'category_name', 'category_id'],
            'brand' => ['brand'],
            'model' => ['model'],
            'specification' => ['specification', 'specifications', 'specification details', 'specs'],
            'warranty_period' => ['warranty period', 'warranty_period', 'warranty'],
        ];

        $indices = [];
        $missingRequired = [];
        $requiredKeys = ['item_name', 'category_name'];

        foreach ($headerMap as $key => $aliases) {
            $indices[$key] = -1;
            foreach ($aliases as $alias) {
                $idx = array_search($alias, $headers);
                if ($idx !== false) {
                    $indices[$key] = $idx;
                    break;
                }
            }
            if ($indices[$key] === -1 && in_array($key, $requiredKeys)) {
                $missingRequired[] = ucwords(str_replace('_', ' ', $key));
            }
        }

        if (!empty($missingRequired)) {
            return back()->with('error', 'Missing required columns in spreadsheet: ' . implode(', ', $missingRequired));
        }

        $errors = [];
        $importData = [];

        // First pass: validation
        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            
            $isEmptyRow = true;
            foreach ($row as $cell) {
                if ($cell !== null && trim($cell) !== '') {
                    $isEmptyRow = false;
                    break;
                }
            }
            if ($isEmptyRow) {
                continue;
            }

            $rowNum = $i + 1;
            
            $itemName = isset($row[$indices['item_name']]) ? trim($row[$indices['item_name']]) : '';
            if (empty($itemName)) {
                $errors[] = "Row {$rowNum}: Product Name is required.";
                continue;
            }

            $categoryName = isset($row[$indices['category_name']]) ? trim($row[$indices['category_name']]) : '';
            if (empty($categoryName)) {
                $errors[] = "Row {$rowNum}: Category Name is required.";
                continue;
            }

            $importData[] = [
                'rowNum' => $rowNum,
                'item_name' => $itemName,
                'category_name' => $categoryName,
                'brand' => $indices['brand'] !== -1 && isset($row[$indices['brand']]) ? trim($row[$indices['brand']]) : null,
                'model' => $indices['model'] !== -1 && isset($row[$indices['model']]) ? trim($row[$indices['model']]) : null,
                'specification' => $indices['specification'] !== -1 && isset($row[$indices['specification']]) ? trim($row[$indices['specification']]) : null,
                'warranty_period' => $indices['warranty_period'] !== -1 && isset($row[$indices['warranty_period']]) ? trim($row[$indices['warranty_period']]) : null,
            ];
        }

        if (!empty($errors)) {
            return back()->with('error', 'Validation failed: ' . implode(' | ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? '... and ' . (count($errors) - 5) . ' more errors.' : ''));
        }

        if (empty($importData)) {
            return back()->with('error', 'No valid rows found to import.');
        }

        try {
            DB::transaction(function() use ($importData) {
                foreach ($importData as $data) {
                    // Check if category exists, otherwise create it
                    $category = Category::where('is_admin_category', false)
                        ->where('category_name', $data['category_name'])
                        ->first();
                    if (!$category) {
                        $category = Category::create([
                            'category_name' => $data['category_name'],
                            'is_admin_category' => false
                        ]);
                    }

                    // Check if item exists, otherwise create it
                    $item = Item::where('is_admin_item', false)
                        ->where('item_name', $data['item_name'])
                        ->first();
                    if (!$item) {
                        Item::create([
                            'item_name' => $data['item_name'],
                            'category_id' => $category->id,
                            'brand' => $data['brand'],
                            'model' => $data['model'],
                            'specification' => $data['specification'],
                            'warranty_period' => $data['warranty_period'],
                            'is_admin_item' => false,
                            'is_pos_component' => (bool) $category->is_pos_component,
                        ]);
                    } else {
                        // Update existing item attributes
                        $item->update([
                            'category_id' => $category->id,
                            'brand' => $data['brand'] ?? $item->brand,
                            'model' => $data['model'] ?? $item->model,
                            'specification' => $data['specification'] ?? $item->specification,
                            'warranty_period' => $data['warranty_period'] ?? $item->warranty_period,
                        ]);
                    }
                }
            });

            return redirect()->route('items.index')->with('success', 'Products imported successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to import products: ' . $e->getMessage());
        }
    }
}
