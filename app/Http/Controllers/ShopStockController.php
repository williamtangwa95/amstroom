<?php

namespace App\Http\Controllers;

use App\Models\ShopStock;
use App\Models\Shop;
use App\Models\Item;
use App\Models\Category;
use App\Models\MainStock;
use App\Models\StockLog;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ShopStockController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $shopId = $user->isOwner() ? $request->get('shop_id', null) : $user->shop_id;

        $query = ShopStock::with('item.category', 'shop');

        if ($shopId) {
            $query->where('shop_id', $shopId);
        }

        if ($user->isOwner()) {
            $query->where('is_admin_stock', false);
        }

        $stocksForStats = (clone $query)->get();

        $totalStockValue = 0;
        $totalExpectedProfit = 0;
        $remainingStockValue = 0;
        $remainingExpectedProfit = 0;
        $soldStockValue = 0;
        $soldExpectedProfit = 0;

        foreach ($stocksForStats as $st) {
            if ($st->item) {
                if ($st->item->components()->exists()) {
                    $bp = $st->item->getDynamicPriceForMainStore('buying_price');
                    $sp = $st->item->getDynamicPriceForMainStore('selling_price');
                } else {
                    $msStock = \App\Models\MainStock::where('item_id', $st->item_id)->orderByDesc('date_received')->first();
                    if ($user->isOwner()) {
                        $bp = $msStock ? $msStock->buying_price : ($st->buying_price > 0 ? $st->buying_price : $st->item->buying_price);
                        $sp = $msStock ? $msStock->selling_price : ($st->selling_price > 0 ? $st->selling_price : $st->item->selling_price);
                    } else {
                        $bp = ($st->buying_price > 0) ? $st->buying_price : ($msStock ? $msStock->buying_price : $st->item->buying_price);
                        $sp = ($st->selling_price > 0) ? $st->selling_price : ($msStock ? $msStock->selling_price : $st->item->selling_price);
                    }
                }
            } else {
                $bp = $st->buying_price;
                $sp = $st->selling_price;
            }

            $totalStockValue += $st->quantity * $bp;
            $totalExpectedProfit += $st->quantity * ($sp - $bp);
            $remainingStockValue += $st->remaining_quantity * $bp;
            $remainingExpectedProfit += $st->remaining_quantity * ($sp - $bp);
            $soldStockValue += ($st->quantity - $st->remaining_quantity) * $bp;
            $soldExpectedProfit += ($st->quantity - $st->remaining_quantity) * ($sp - $bp);
        }

        $totalQuantity = $stocksForStats->sum('quantity');
        $totalRemainingQty = $stocksForStats->sum('remaining_quantity');
        $totalSoldQty = $totalQuantity - $totalRemainingQty;

        $shops  = $user->isOwner() ? Shop::active()->get() : collect();

        $items = collect();
        $categories = collect();
        if ($user->isOwner()) {
            $categories = \App\Models\Category::where('is_admin_category', false)->orderBy('category_name')->get();
            $items = \App\Models\Item::where('is_admin_item', false)->orderBy('item_name')->get();
        } elseif ($user->isShopAdmin() || $user->isSeller()) {
            $items = \App\Models\Item::with(['shopStocks' => function ($q) use ($user) {
                $q->where('shop_id', $user->shop_id);
            }, 'mainStocks'])->where(function ($q) use ($user) {
                $q->where('is_admin_item', false)
                  ->orWhere(function ($sq) use ($user) {
                      $sq->where('is_admin_item', true)
                         ->where('shop_id', $user->shop_id);
                  });
            })->orderBy('item_name')->get();

            $categories = \App\Models\Category::where(function ($q) use ($user) {
                $q->where('is_admin_category', false)
                  ->orWhere(function ($sq) use ($user) {
                      $sq->where('is_admin_category', true)
                         ->where('shop_id', $user->shop_id);
                  });
            })->orderBy('category_name')->get();
        }

        $lowStockQuery = ShopStock::query();
        if (!$user->isOwner()) {
            $lowStockQuery->where('shop_stocks.shop_id', $user->shop_id);
        } else {
            if ($shopId) {
                $lowStockQuery->where('shop_stocks.shop_id', $shopId);
            }
            $lowStockQuery->where('shop_stocks.is_admin_stock', false);
        }

        $lowStockItems = DB::table(DB::raw("({$lowStockQuery->select('shop_stocks.shop_id', 'shop_stocks.item_id', DB::raw('SUM(shop_stocks.remaining_quantity) as total_rem'), DB::raw('MAX(shop_stocks.low_stock_alert) as alert_thresh'))->groupBy('shop_stocks.shop_id', 'shop_stocks.item_id')->havingRaw('SUM(shop_stocks.remaining_quantity) > 0 AND SUM(shop_stocks.remaining_quantity) <= MAX(shop_stocks.low_stock_alert)')->toSql()}) as sub"))
            ->mergeBindings($lowStockQuery->toBase())
            ->count();

        $pendingPriceItemsCount = ShopStock::where('is_price_pending', true)
            ->when(!$user->isOwner(), fn($q) => $q->where('shop_id', $user->shop_id))
            ->when($user->isOwner() && $shopId, fn($q) => $q->where('shop_id', $shopId))
            ->when($user->isOwner() && !$shopId, fn($q) => $q->where('is_admin_stock', false))
            ->distinct('item_id')
            ->count('item_id');

        $units = \App\Models\Unit::orderBy('name')->get();

        $stocks = collect();

        return view('shop-stock.index', compact('stocks', 'shops', 'shopId', 'lowStockItems', 'pendingPriceItemsCount', 'items', 'categories', 'units', 'totalStockValue', 'totalExpectedProfit', 'remainingStockValue', 'remainingExpectedProfit', 'soldStockValue', 'soldExpectedProfit', 'totalQuantity', 'totalRemainingQty', 'totalSoldQty'));
    }

    public function data(Request $request)
    {
        $user = Auth::user();
        $shopId = $user->isOwner() ? $request->get('shop_id', null) : $user->shop_id;

        $query = ShopStock::query();

        if ($shopId) {
            $query->where('shop_stocks.shop_id', $shopId);
        }

        if ($user->isOwner()) {
            $query->where('shop_stocks.is_admin_stock', false);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('item', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        $itemId = $request->input('item_id', $request->input('product_id'));
        if (!empty($itemId)) {
            $query->where('shop_stocks.item_id', $itemId);
        }

        $searchValue = trim($request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $q->orWhereHas('item', function ($sq) use ($searchValue) {
                    $sq->where('item_name', 'like', "%{$searchValue}%")
                       ->orWhere('brand', 'like', "%{$searchValue}%")
                       ->orWhere('model', 'like', "%{$searchValue}%")
                       ->orWhereHas('category', function ($cq) use ($searchValue) {
                           $cq->where('category_name', 'like', "%{$searchValue}%");
                       });
                })->orWhereHas('shop', function ($sq) use ($searchValue) {
                    $sq->where('shop_name', 'like', "%{$searchValue}%");
                });
            });
        }

        $groupedQuery = (clone $query)
            ->select(
                'shop_stocks.shop_id',
                'shop_stocks.item_id',
                'shop_stocks.buying_price',
                'shop_stocks.selling_price',
                'shop_stocks.is_admin_stock',
                'shop_stocks.low_stock_alert',
                DB::raw('SUM(shop_stocks.quantity) as total_quantity'),
                DB::raw('SUM(shop_stocks.remaining_quantity) as total_remaining_quantity'),
                DB::raw('MIN(shop_stocks.id) as first_id'),
                DB::raw('GROUP_CONCAT(shop_stocks.id) as all_ids_str'),
                DB::raw('MAX(shop_stocks.is_price_pending) as has_price_pending'),
                DB::raw('MAX(shop_stocks.pending_selling_price) as max_pending_selling_price')
            )
            ->groupBy(
                'shop_stocks.shop_id',
                'shop_stocks.item_id',
                'shop_stocks.buying_price',
                'shop_stocks.selling_price',
                'shop_stocks.is_admin_stock',
                'shop_stocks.low_stock_alert'
            );

        $recordsTotal = DB::table(DB::raw("({$groupedQuery->toBase()->toSql()}) as sub"))
            ->mergeBindings($groupedQuery->toBase())
            ->count();
        $recordsFiltered = $recordsTotal;

        // Order affected items with pending price changes to the top first
        $groupedQuery->orderBy(DB::raw('MAX(shop_stocks.is_price_pending)'), 'desc');

        $orderColumnIndex = $request->input('order.0.column', 3);
        $orderDirection = strtolower($request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        switch ((int) $orderColumnIndex) {
            case 2:
                $groupedQuery->leftJoin('shops', 'shops.id', '=', 'shop_stocks.shop_id')
                      ->orderBy('shops.shop_name', $orderDirection);
                break;
            case 3:
                $groupedQuery->leftJoin('items', 'items.id', '=', 'shop_stocks.item_id')
                      ->orderBy('items.item_name', $orderDirection);
                break;
            case 5:
                $groupedQuery->orderBy(DB::raw('SUM(shop_stocks.quantity)'), $orderDirection);
                break;
            case 6:
                $groupedQuery->orderBy(DB::raw('SUM(shop_stocks.remaining_quantity)'), $orderDirection);
                break;
            case 8:
                $groupedQuery->orderBy('shop_stocks.buying_price', $orderDirection);
                break;
            case 9:
                $groupedQuery->orderBy('shop_stocks.selling_price', $orderDirection);
                break;
            default:
                $groupedQuery->leftJoin('items', 'items.id', '=', 'shop_stocks.item_id')
                      ->orderBy('items.item_name', $orderDirection);
                break;
        }

        $start = max(0, (int) $request->input('start', 0));
        $allowedLengths = [10, 25, 50, 100];
        $requestedLength = (int) $request->input('length', 10);
        $length = in_array($requestedLength, $allowedLengths, true) ? $requestedLength : 10;

        $pageGroupedStocks = $groupedQuery->skip($start)->take($length)->get();

        $itemIds = $pageGroupedStocks->pluck('item_id')->unique()->toArray();
        $shopIds = $pageGroupedStocks->pluck('shop_id')->unique()->toArray();

        $overallRemainingMap = ShopStock::whereIn('shop_id', $shopIds)
            ->whereIn('item_id', $itemIds)
            ->select('shop_id', 'item_id', DB::raw('SUM(remaining_quantity) as overall_remaining'))
            ->groupBy('shop_id', 'item_id')
            ->get()
            ->keyBy(fn($r) => $r->shop_id . '_' . $r->item_id);

        $data = [];
        $iterator = $start + 1;

        foreach ($pageGroupedStocks as $groupRow) {
            $allIds = array_map('intval', explode(',', $groupRow->all_ids_str));

            $firstSt = ShopStock::with(['item.category', 'item.unit', 'shop'])
                ->whereIn('id', $allIds)
                ->where('remaining_quantity', '>', 0)
                ->first() ?? ShopStock::with(['item.category', 'item.unit', 'shop'])->find($groupRow->first_id);
            if (!$firstSt) continue;

            $totalQty = (int) $groupRow->total_quantity;
            $totalRemainingQty = (int) $groupRow->total_remaining_quantity;

            $key = $groupRow->shop_id . '_' . $groupRow->item_id;
            $overallItemRemaining = isset($overallRemainingMap[$key]) ? (int) $overallRemainingMap[$key]->overall_remaining : $totalRemainingQty;
            $isLowStockGroup = ($overallItemRemaining > 0 && $overallItemRemaining <= $groupRow->low_stock_alert);

            $checkbox = (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id))
                ? '<input type="checkbox" class="stock-checkbox-parent" data-ids=\'' . json_encode($allIds) . '\' style="cursor:pointer;">'
                : '<input type="checkbox" disabled style="cursor:not-allowed; opacity: 0.5;">';

            $shopName = e($firstSt->shop->shop_name ?? 'N/A');

            $imageHtml = $firstSt->item?->image_path
                ? '<div class="product-img-wrapper overflow-hidden rounded position-relative" style="width: 36px; height: 36px; flex-shrink: 0; cursor: pointer; border: 1px solid var(--card-border);" onclick="zoomProductImage(\'' . asset('media/' . $firstSt->item->image_path) . '\', \'' . addslashes(e($firstSt->item->item_name ?? '')) . '\')" title="Click to zoom image">
                    <img src="' . asset('media/' . $firstSt->item->image_path) . '" alt="' . e($firstSt->item->item_name ?? '') . '" class="product-img-thumb w-100 h-100" style="object-fit: cover; transition: transform 0.25s ease;">
                    <div class="img-zoom-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0, 0, 0, 0.45); opacity: 0; transition: opacity 0.2s ease;">
                        <i class="bi bi-zoom-in text-white fs-6"></i>
                    </div>
                </div>'
                : '<div class="rounded d-flex align-items-center justify-content-center bg-light text-muted" style="width:36px;height:36px;border:1px solid var(--card-border);flex-shrink:0;"><i class="bi bi-image" style="font-size:0.8rem;"></i></div>';

            $hasPendingPrice = ShopStock::whereIn('id', $allIds)->where('is_price_pending', true)->exists();

            $allStocks = ShopStock::whereIn('id', $allIds)->orderByDesc('id')->get();
            $totalBatchesCount = $allStocks->count();

            $productHtml = '<div class="d-flex align-items-center gap-2">' . $imageHtml . '<div>';
            $productHtml .= '<div style="font-weight:600;font-size:.83rem;">' . e($firstSt->item->item_name ?? 'N/A') . '</div>';
            $productHtml .= '<div style="font-size:.7rem;color:var(--text-secondary);">' . e($firstSt->item->brand ?? '');
            if ($totalBatchesCount > 1) {
                $productHtml .= ' <span class="badge bg-info text-dark ms-1 toggle-child-details" style="cursor:pointer;font-size:0.65rem;" title="Click to view batches breakdown"><i class="bi bi-layers-fill me-1"></i>' . $totalBatchesCount . ' Batches</span>';
            }
            if ($firstSt->is_admin_stock) {
                $productHtml .= ' <span style="background:rgba(57,178,255,.12);color:#39b2ff;padding:.15rem .4rem;border-radius:6px;font-size:.65rem;font-weight:600;margin-left:5px;">Admin Stock</span>';
            }
            if ($hasPendingPrice) {
                $productHtml .= ' <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;" title="Main Store buying price updated! Selling price update required."><i class="bi bi-exclamation-triangle-fill me-1"></i> Price Pending</span>';
            }
            $productHtml .= '</div></div></div>';

            $categoryHtml = '<span style="background:rgba(188,140,255,.12);color:#bc8cff;padding:.2rem .5rem;border-radius:6px;font-size:.73rem;">' . e($firstSt->item?->category?->category_name ?? 'General') . '</span>';

            $unitSymbol = $firstSt->unit_symbol ?? 'pc';
            if ($totalRemainingQty == 0) {
                $remainingHtml = '<strong style="color:#e94560;font-size:.9rem;">0</strong> <small style="color:var(--text-secondary);font-size:.72rem;">' . e($unitSymbol) . '</small> <span class="badge bg-danger ms-1" style="font-size:0.65rem;">Out of Stock</span>';
            } else {
                $remainingHtml = '<strong style="color:' . ($isLowStockGroup ? '#e94560' : '#3fb950') . ';font-size:.9rem;">' . $totalRemainingQty . '</strong> <small style="color:var(--text-secondary);font-size:.72rem;">' . e($unitSymbol) . '</small>';
                if ($isLowStockGroup) {
                    $remainingHtml .= ' <i class="bi bi-exclamation-triangle-fill ms-1" style="color:#e94560;font-size:.75rem;" title="Low Stock!"></i>';
                }
            }

            $alertHtml = '<span class="d-inline-flex align-items-center gap-1 text-nowrap">' . e($firstSt->low_stock_alert) . ' <small class="text-muted">units</small>';
            if (auth()->user()->isOwner() || auth()->user()->isShopAdmin()) {
                $alertHtml .= '<button type="button" class="btn btn-xs btn-outline-warning btn-edit-alert p-0 px-1" data-ids=\'' . json_encode($allIds) . '\' data-current="' . $firstSt->low_stock_alert . '" data-item="' . e($firstSt->item->item_name ?? 'Item') . '" title="Edit Alert Threshold"><i class="bi bi-pencil" style="font-size:.65rem;"></i></button>';
            }
            $alertHtml .= '</span>';

            if (auth()->user()->isOwner()) {
                if ($firstSt->item && $firstSt->item->components()->exists()) {
                    $displayBp = $firstSt->item->getDynamicPriceForMainStore('buying_price');
                    $displaySp = $firstSt->item->getDynamicPriceForMainStore('selling_price');
                } else {
                    $msStock = \App\Models\MainStock::where('item_id', $firstSt->item_id)->orderByDesc('date_received')->first();
                    $displayBp = $msStock ? $msStock->buying_price : $firstSt->buying_price;
                    $displaySp = $msStock ? $msStock->selling_price : $firstSt->selling_price;
                }
            } else {
                $displayBp = $firstSt->buying_price;
                $displaySp = $firstSt->selling_price;
            }

            $buyingPriceHtml = 'TZS ' . number_format($displayBp, 0);
            $sellingPriceHtml = 'TZS ' . number_format($displaySp, 0);

            // Build batch details sub-table HTML inside child template (showing all batches including remaining_quantity = 0 for physical verification)
            $childTableHtml = '<div class="child-details-template d-none text-start" style="width:100% !important;"><div class="ss-batch-panel">';
            $childTableHtml .= '<div class="ss-batch-panel-head">'
                . '<span class="ss-batch-panel-title"><i class="bi bi-layers-fill"></i> Stock Batches</span>'
                . '<span class="ss-batch-count-pill">' . $totalBatchesCount . ' Batch' . ($totalBatchesCount > 1 ? 'es' : '') . '</span>'
                . '</div>';

            // ── DESKTOP TABLE (md and up) ─────────────────────────────────
            $childTableHtml .= '<div class="d-none d-md-block"><div class="table-responsive">';
            $childTableHtml .= '<table class="table table-sm table-bordered align-middle mb-0" style="font-size:0.75rem; border-color:var(--card-border);">';
            $childTableHtml .= '<thead><tr class="table-dark" style="font-size:0.72rem;">';
            $childTableHtml .= '<th>Batch #</th><th>Date Received</th><th>Stock Type</th><th>Initial Qty</th><th>Sold Qty</th><th>Remaining Qty</th>';
            if (auth()->user()->isOwner() || auth()->user()->isShopAdmin()) {
                $childTableHtml .= '<th>Buying Price</th>';
            }
            $childTableHtml .= '<th>Selling Price</th><th class="text-end">Batch Actions</th></tr></thead><tbody>';

            foreach ($allStocks as $batch) {
                $canDeleteBatch = auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id && $batch->is_admin_stock);
                $canTransferBatch = (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) && $batch->is_admin_stock && $batch->remaining_quantity > 0;
                $batchTypeTag = $batch->is_admin_stock
                    ? '<span class="badge bg-info text-dark" style="font-size:0.65rem;">Admin Stock</span>'
                    : '<span class="badge bg-secondary" style="font-size:0.65rem;">Owner Stock</span>';

                $soldBatchQty    = max(0, $batch->quantity - $batch->remaining_quantity);
                $isZeroRemaining = ($batch->remaining_quantity <= 0);

                // Shared action buttons
                $batchActions = '<div class="d-inline-flex align-items-center gap-1">';
                $batchActions .= '<a href="' . route('shop-stock.show', $batch) . '" class="btn btn-xs btn-outline-custom p-0 px-1" title="View Batch Details"><i class="bi bi-eye"></i></a>';
                if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) {
                    $batchActions .= '<a href="' . route('shop-stock.edit', $batch) . '" class="btn btn-xs btn-outline-custom p-0 px-1" title="Edit Batch"><i class="bi bi-pencil"></i></a>';
                }
                if ($canDeleteBatch) {
                    if ($batch->quantity != $batch->remaining_quantity) {
                        $batchActions .= '<button type="button" class="btn btn-xs btn-outline-secondary p-0 px-1" disabled title="Cannot delete: sales have occurred"><i class="bi bi-trash"></i></button>';
                    } else {
                        $batchActions .= '<form action="' . route('shop-stock.destroy', $batch) . '" method="POST" class="d-inline delete-stock-form">'
                            . csrf_field() . method_field('DELETE')
                            . '<button type="button" class="btn btn-xs btn-outline-danger confirm-delete-btn p-0 px-1" title="Delete Batch"><i class="bi bi-trash"></i></button>'
                            . '</form>';
                    }
                }
                $canTransferBatch = (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) && $batch->is_admin_stock && $batch->remaining_quantity > 0;
                if ($canTransferBatch) {
                    $batchActions .= '<button type="button" class="btn btn-xs btn-outline-warning btn-transfer-to-owner p-0 px-1" '
                        . 'data-id="' . $batch->id . '" '
                        . 'data-item-name="' . e($batch->item->item_name ?? 'Product') . '" '
                        . 'data-total-qty="' . $batch->quantity . '" '
                        . 'data-sold-qty="' . $soldBatchQty . '" '
                        . 'data-remaining-qty="' . $batch->remaining_quantity . '" '
                        . 'data-buying-price="' . (float)$batch->buying_price . '" '
                        . 'data-selling-price="' . (float)$batch->selling_price . '" '
                        . 'title="Transfer Admin Stock to Owner Stock">'
                        . '<i class="bi bi-arrow-left-right"></i>'
                        . '</button>';
                }
                if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) {
                    $batchChecked = $batch->allow_components ? 'checked' : '';
                    $batchActions .= '<div class="form-check form-switch ms-1 mb-0 d-inline-flex align-items-center" title="Toggle custom components on sell">'
                        . '<input class="form-check-input toggle-components-btn" type="checkbox" data-id="' . $batch->id . '" style="cursor:pointer;width:28px;height:14px;" ' . $batchChecked . '>'
                        . '</div>';
                }
                $batchActions .= '</div>';

                $childTableHtml .= '<tr' . ($isZeroRemaining ? ' style="opacity:0.85;"' : '') . '>';
                $childTableHtml .= '<td><strong>#' . $batch->id . '</strong></td>';
                $childTableHtml .= '<td>' . ($batch->date_received ? $batch->date_received->format('M d, Y') : 'N/A') . '</td>';
                $childTableHtml .= '<td>' . $batchTypeTag . '</td>';
                $childTableHtml .= '<td>' . $batch->quantity . '</td>';
                $childTableHtml .= '<td><span class="fw-600 text-info">' . $soldBatchQty . '</span></td>';
                if ($isZeroRemaining) {
                    $childTableHtml .= '<td><span class="badge bg-danger" style="font-size:0.72rem;">0 (Sold Out)</span></td>';
                } else {
                    $childTableHtml .= '<td><strong class="text-success">' . $batch->remaining_quantity . '</strong></td>';
                }
                if (auth()->user()->isOwner() || auth()->user()->isShopAdmin()) {
                    $childTableHtml .= '<td>TZS ' . number_format($batch->buying_price, 0) . '</td>';
                }
                $childTableHtml .= '<td>TZS ' . number_format($batch->selling_price, 0) . '</td>';
                $childTableHtml .= '<td class="text-end">' . $batchActions . '</td>';
                $childTableHtml .= '</tr>';
            }
            $childTableHtml .= '</tbody></table></div></div>'; // end desktop table

            // ── MOBILE CARDS (below md) ───────────────────────────────────
            $childTableHtml .= '<div class="d-md-none ss-batch-cards">';
            foreach ($allStocks as $batch) {
                $canDeleteBatch = auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id && $batch->is_admin_stock);
                $canTransferBatch = (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) && $batch->is_admin_stock && $batch->remaining_quantity > 0;
                $batchTypeTag = $batch->is_admin_stock
                    ? '<span class="ss-batch-type is-admin">Admin Stock</span>'
                    : '<span class="ss-batch-type is-owner">Owner Stock</span>';

                $soldBatchQty    = max(0, $batch->quantity - $batch->remaining_quantity);
                $isZeroRemaining = ($batch->remaining_quantity <= 0);
                $remainingDisplay = $isZeroRemaining
                    ? '<span class="ss-batch-soldout">Sold Out</span>'
                    : '<span class="ss-batch-qty-val text-success">' . number_format($batch->remaining_quantity) . '</span>';

                // Mobile action buttons (labeled)
                $mobileBatchActions = '<div class="ss-batch-actions">';
                $mobileBatchActions .= '<a href="' . route('shop-stock.show', $batch) . '" class="btn btn-xs btn-outline-custom"><i class="bi bi-eye me-1"></i>View</a>';
                if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) {
                    $mobileBatchActions .= '<a href="' . route('shop-stock.edit', $batch) . '" class="btn btn-xs btn-outline-custom"><i class="bi bi-pencil me-1"></i>Edit</a>';
                }
                if ($canDeleteBatch) {
                    if ($batch->quantity != $batch->remaining_quantity) {
                        $mobileBatchActions .= '<button type="button" class="btn btn-xs btn-outline-secondary" disabled title="Cannot delete: sales have occurred"><i class="bi bi-trash me-1"></i>Delete</button>';
                    } else {
                        $mobileBatchActions .= '<form action="' . route('shop-stock.destroy', $batch) . '" method="POST" class="d-inline delete-stock-form">'
                            . csrf_field() . method_field('DELETE')
                            . '<button type="button" class="btn btn-xs btn-outline-danger confirm-delete-btn"><i class="bi bi-trash me-1"></i>Delete</button>'
                            . '</form>';
                    }
                }
                if ($canTransferBatch) {
                    $mobileBatchActions .= '<button type="button" class="btn btn-xs btn-outline-warning btn-transfer-to-owner" '
                        . 'data-id="' . $batch->id . '" '
                        . 'data-item-name="' . e($batch->item->item_name ?? 'Product') . '" '
                        . 'data-total-qty="' . $batch->quantity . '" '
                        . 'data-sold-qty="' . $soldBatchQty . '" '
                        . 'data-remaining-qty="' . $batch->remaining_quantity . '" '
                        . 'data-buying-price="' . (float)$batch->buying_price . '" '
                        . 'data-selling-price="' . (float)$batch->selling_price . '" '
                        . 'title="Transfer Admin Stock to Owner Stock">'
                        . '<i class="bi bi-arrow-left-right me-1"></i>To Owner'
                        . '</button>';
                }
                if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $batch->shop_id)) {
                    $batchChecked = $batch->allow_components ? 'checked' : '';
                    $mobileBatchActions .= '<label class="ss-batch-comp-toggle">'
                        . '<span>Components</span>'
                        . '<span class="form-check form-switch mb-0">'
                        . '<input class="form-check-input toggle-components-btn" type="checkbox" data-id="' . $batch->id . '" ' . $batchChecked . '>'
                        . '</span></label>';
                }
                $mobileBatchActions .= '</div>';

                $showBuying = auth()->user()->isOwner() || auth()->user()->isShopAdmin();

                $childTableHtml .= '<div class="ss-batch-card' . ($isZeroRemaining ? ' is-empty' : '') . '">';
                // Card header: Batch # + Type on left, Date on right
                $childTableHtml .= '<div class="ss-batch-card-head">'
                    . '<div class="ss-batch-id-wrap"><span class="ss-batch-id">Batch #' . $batch->id . '</span>' . $batchTypeTag . '</div>'
                    . '<span class="ss-batch-date"><i class="bi bi-calendar3"></i> ' . ($batch->date_received ? $batch->date_received->format('M d, Y') : 'N/A') . '</span>'
                    . '</div>';

                // 3-column Qty strip
                $childTableHtml .= '<div class="ss-batch-qty-grid">'
                    . '<div class="ss-batch-qty-box"><span class="ss-batch-qty-lbl">Initial</span><span class="ss-batch-qty-val">' . number_format($batch->quantity) . '</span></div>'
                    . '<div class="ss-batch-qty-box"><span class="ss-batch-qty-lbl">Sold</span><span class="ss-batch-qty-val text-primary">' . number_format($soldBatchQty) . '</span></div>'
                    . '<div class="ss-batch-qty-box"><span class="ss-batch-qty-lbl">Remaining</span>' . $remainingDisplay . '</div>'
                    . '</div>';

                // Pricing strip
                $childTableHtml .= '<div class="ss-batch-price-grid' . ($showBuying ? '' : ' is-single') . '">';
                if ($showBuying) {
                    $childTableHtml .= '<div class="ss-batch-price-box"><span class="ss-batch-price-lbl">Buying Price</span><span class="ss-batch-price-val">TZS ' . number_format($batch->buying_price, 0) . '</span></div>';
                }
                $childTableHtml .= '<div class="ss-batch-price-box is-selling"><span class="ss-batch-price-lbl">Selling Price</span><span class="ss-batch-price-val">TZS ' . number_format($batch->selling_price, 0) . '</span></div>';
                $childTableHtml .= '</div>';

                // Footer actions
                $childTableHtml .= '<div class="ss-batch-card-foot">' . $mobileBatchActions . '</div>';
                $childTableHtml .= '</div>'; // end batch card
            }
            $childTableHtml .= '</div>'; // end mobile cards

            $childTableHtml .= '</div></div>'; // close outer wrapper

            $canDeleteFirst = auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id && $firstSt->is_admin_stock);

            $actions = '<div class="ss-row-actions">';
            $actions .= '<button type="button" class="btn btn-xs btn-outline-info toggle-child-details" title="Toggle batch details"><i class="bi bi-chevron-down"></i><span class="d-inline d-md-none ms-1">Batches</span></button>';
            
            if ($hasPendingPrice && (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id))) {
                $pendingPriceVal = $firstSt->pending_selling_price > 0 ? $firstSt->pending_selling_price : $firstSt->selling_price;
                $actions .= '<button type="button" class="btn btn-xs btn-warning text-dark fw-bold btn-update-shop-selling-price" '
                    . 'data-id="' . $firstSt->id . '" '
                    . 'data-all-ids=\'' . json_encode($allIds) . '\' '
                    . 'data-item-name="' . e($firstSt->item->item_name ?? 'Item') . '" '
                    . 'data-buying-price="' . (float)$firstSt->buying_price . '" '
                    . 'data-selling-price="' . (float)$firstSt->selling_price . '" '
                    . 'data-pending-price="' . (float)$pendingPriceVal . '" '
                    . 'title="Update Shop Stock Selling Price">'
                    . '<i class="bi bi-currency-dollar"></i><span class="ms-1">Price</span>'
                    . '</button>';
            }

            if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id)) {
                $actions .= '<button type="button" class="btn btn-xs btn-outline-success btn-quick-restock" data-shop-id="' . $firstSt->shop_id . '" data-item-id="' . $firstSt->item_id . '" data-item-name="' . e($firstSt->item->item_name ?? '') . '" data-buying-price="' . (int)$firstSt->buying_price . '" data-selling-price="' . (int)$firstSt->selling_price . '" data-low-stock-alert="' . $firstSt->low_stock_alert . '" data-is-admin-stock="' . ($firstSt->is_admin_stock ? 1 : 0) . '" title="Quick Restock"><i class="bi bi-plus-square"></i></button>';
            }
            $actions .= '<a href="' . route('shop-stock.show', $firstSt) . '" class="btn btn-xs btn-outline-custom" title="View details"><i class="bi bi-eye"></i></a>';
            if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id)) {
                $actions .= '<a href="' . route('shop-stock.edit', $firstSt) . '" class="btn btn-xs btn-outline-custom" title="Edit batch"><i class="bi bi-pencil"></i></a>';
                $canTransferFirst = (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id)) && $firstSt->is_admin_stock && $firstSt->remaining_quantity > 0;
                if ($canTransferFirst) {
                    $soldFirstQty = max(0, $firstSt->quantity - $firstSt->remaining_quantity);
                    $actions .= '<button type="button" class="btn btn-xs btn-outline-warning btn-transfer-to-owner" '
                        . 'data-id="' . $firstSt->id . '" '
                        . 'data-item-name="' . e($firstSt->item->item_name ?? 'Product') . '" '
                        . 'data-total-qty="' . $firstSt->quantity . '" '
                        . 'data-sold-qty="' . $soldFirstQty . '" '
                        . 'data-remaining-qty="' . $firstSt->remaining_quantity . '" '
                        . 'data-buying-price="' . (float)$firstSt->buying_price . '" '
                        . 'data-selling-price="' . (float)$firstSt->selling_price . '" '
                        . 'title="Transfer Admin Stock to Owner Stock">'
                        . '<i class="bi bi-arrow-left-right"></i><span class="d-inline d-md-none ms-1">To Owner</span>'
                        . '</button>';
                }
                if ($canDeleteFirst) {
                    if ($firstSt->quantity != $firstSt->remaining_quantity) {
                        $actions .= '<button type="button" class="btn btn-xs btn-outline-secondary" disabled title="Cannot delete stock batch because sales have already occurred"><i class="bi bi-trash"></i></button>';
                    } else {
                        $actions .= '<form action="' . route('shop-stock.destroy', $firstSt) . '" method="POST" class="d-inline delete-stock-form m-0">'
                            . csrf_field()
                            . method_field('DELETE')
                            . '<button type="button" class="btn btn-xs btn-outline-danger confirm-delete-btn" title="Delete stock batch"><i class="bi bi-trash"></i></button>'
                            . '</form>';
                    }
                }
                $checked = $firstSt->allow_components ? 'checked' : '';
                $actions .= '<div class="form-check form-switch ss-comp-switch" title="Toggle custom components capability on sell">
                    <input class="form-check-input toggle-components-btn" type="checkbox" data-id="' . $firstSt->id . '" ' . $checked . '>
                </div>';
            }
            $actions .= $childTableHtml;
            $actions .= '</div>';

            $row = [
                'checkbox' => $checkbox,
                'iteration' => $iterator++,
                'shop' => $shopName,
                'product' => $productHtml,
                'category' => $categoryHtml,
                'initial_qty' => $totalQty,
                'remaining_qty' => $remainingHtml,
                'alert_threshold' => $alertHtml,
                'selling_price' => $sellingPriceHtml,
                'actions' => $actions,
            ];

            if (auth()->user()->isOwner() || auth()->user()->isShopAdmin()) {
                $row['buying_price'] = $buyingPriceHtml;
            }

            $data[] = $row;
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function storeAdminStock(Request $request)
    {
        $user = Auth::user();
        if (!$user->isShopAdmin()) {
            abort(403, 'Only shop admins can add admin stock.');
        }

        $products = $request->input('products', []);

        if (empty($products)) {
            // Fallback for single product inputs (backward compatibility)
            $products = [[
                'create_new_product' => $request->boolean('create_new_product'),
                'create_new_category' => $request->boolean('create_new_category'),
                'item_id' => $request->item_id,
                'new_item_name' => $request->new_item_name,
                'unit_id' => $request->unit_id,
                'category_id' => $request->category_id,
                'new_category_name' => $request->new_category_name,
                'brand' => $request->brand,
                'model' => $request->model,
                'specification' => $request->specification,
                'quantity' => $request->quantity,
                'buying_price' => $request->buying_price,
                'selling_price' => $request->selling_price,
            ]];
        }

        $request->validate([
            'date_received' => 'required|date',
        ]);

        $dateReceived = $request->date_received;

        // Validate each product row
        foreach ($products as $index => $pData) {
            $createNew = filter_var($pData['create_new_product'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $createNewCategory = filter_var($pData['create_new_category'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $rules = [];
            if ($createNew) {
                if ($createNewCategory) {
                    $rules = [
                        'new_item_name'     => 'required|string|max:150',
                        'new_category_name' => 'required|string|max:100',
                        'brand'             => 'nullable|string|max:100',
                        'model'             => 'nullable|string|max:100',
                        'specification'     => 'nullable|string',
                        'buying_price'      => 'required|numeric|min:0',
                        'selling_price'     => 'required|numeric|min:' . ($pData['buying_price'] ?? 0),
                        'quantity'          => 'required|integer|min:1',
                    ];
                } else {
                    $rules = [
                        'new_item_name' => 'required|string|max:150',
                        'category_id'   => 'required|exists:categories,id',
                        'brand'         => 'nullable|string|max:100',
                        'model'         => 'nullable|string|max:100',
                        'specification' => 'nullable|string',
                        'buying_price'  => 'required|numeric|min:0',
                        'selling_price' => 'required|numeric|min:' . ($pData['buying_price'] ?? 0),
                        'quantity'      => 'required|integer|min:1',
                    ];
                }
            } else {
                $rules = [
                    'item_id'       => 'required|exists:items,id',
                    'buying_price'  => 'required|numeric|min:0',
                    'selling_price' => 'required|numeric|min:' . ($pData['buying_price'] ?? 0),
                    'quantity'      => 'required|integer|min:1',
                ];
            }

            $validator = \Illuminate\Support\Facades\Validator::make($pData, $rules, [
                'selling_price.min' => 'Product #' . ($index + 1) . ': The selling price must be greater than or equal to the buying price.',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($products, $user, $dateReceived) {
            foreach ($products as $pData) {
                $createNew = filter_var($pData['create_new_product'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $createNewCategory = filter_var($pData['create_new_category'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($createNew) {
                    if ($createNewCategory) {
                        $categoryName = trim($pData['new_category_name']);
                        $category = \App\Models\Category::where(function($q) use ($user) {
                            $q->where('is_admin_category', false)
                              ->orWhere(function($sq) use ($user) {
                                  $sq->where('is_admin_category', true)
                                     ->where('shop_id', $user->shop_id);
                              });
                        })->where('category_name', $categoryName)->first();

                        if (!$category) {
                            $category = \App\Models\Category::create([
                                'category_name'     => $categoryName,
                                'is_admin_category' => true,
                                'shop_id'           => $user->shop_id,
                            ]);
                        }
                        $categoryId = $category->id;
                    } else {
                        $categoryId = $pData['category_id'];
                        $category = \App\Models\Category::find($categoryId);
                    }

                    $item = \App\Models\Item::create([
                        'item_name'        => $pData['new_item_name'],
                        'category_id'      => $categoryId,
                        'unit_id'          => !empty($pData['unit_id']) ? (int)$pData['unit_id'] : null,
                        'brand'            => $pData['brand'] ?? null,
                        'model'            => $pData['model'] ?? null,
                        'specification'    => $pData['specification'] ?? null,
                        'is_admin_item'    => true,
                        'is_pos_component' => (bool) ($category?->is_pos_component ?? false),
                        'shop_id'          => $user->shop_id,
                    ]);
                    $itemId = $item->id;
                } else {
                    $itemId = $pData['item_id'];
                }

                $stock = ShopStock::create([
                    'shop_id'            => $user->shop_id,
                    'item_id'            => $itemId,
                    'buying_price'       => $pData['buying_price'],
                    'selling_price'      => $pData['selling_price'],
                    'quantity'           => $pData['quantity'],
                    'remaining_quantity' => $pData['quantity'],
                    'low_stock_alert'    => 1,
                    'date_received'      => $dateReceived,
                    'is_price_pending'   => false,
                    'is_sellable'        => true,
                    'is_admin_stock'     => true,
                ]);

                \App\Models\StockLog::create([
                    'item_id'          => $stock->item_id,
                    'from_location'    => 'Supplier (Admin)',
                    'to_location'      => $user->shop->shop_name,
                    'quantity'         => $stock->quantity,
                    'transaction_type' => 'STOCK_RECEIVED',
                    'performed_by'     => $user->id,
                    'date'             => $stock->date_received,
                    'notes'            => 'Admin stock added directly to shop',
                    'is_admin_stock'   => true,
                ]);

                $item = \App\Models\Item::findOrFail($itemId);
                $sellers = \App\Models\User::where('shop_id', $user->shop_id)
                    ->where('role', 'seller')
                    ->get();
                foreach ($sellers as $seller) {
                    \App\Models\Notification::create([
                        'user_id' => $seller->id,
                        'title'   => 'New Admin Stock Added',
                        'message' => "Admin has added new stock for \"{$item->item_name}\" (Qty: {$stock->quantity}) to the shop stock.",
                    ]);
                }
            }
        });

        return redirect()->route('shop-stock.index')
            ->with('success', 'Admin stock added to shop successfully.');
    }

    public function storeOwnerStock(Request $request)
    {
        $user = Auth::user();
        if (!$user->isShopAdmin() || !$user->allow_stock_addition) {
            abort(403, 'Unauthorized action.');
        }

        // Check if products array is present
        if ($request->has('products')) {
            $products = $request->input('products');
            if (!is_array($products)) {
                return redirect()->back()->withErrors(['products' => 'Invalid products data.']);
            }

            // Loop and perform manual validation
            foreach ($products as $idx => $prod) {
                $pNum = $idx + 1;
                $createNew = filter_var($prod['create_new_product'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $createNewCategory = filter_var($prod['create_new_category'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($createNew) {
                    if (empty($prod['new_item_name'])) {
                        return redirect()->back()->withErrors(["products" => "Product #{$pNum}: Product Name is required."])->withInput();
                    }
                    if ($createNewCategory) {
                        if (empty($prod['new_category_name'])) {
                            return redirect()->back()->withErrors(["products" => "Product #{$pNum}: Category Name is required."])->withInput();
                        }
                    } else {
                        if (empty($prod['category_id'])) {
                            return redirect()->back()->withErrors(["products" => "Product #{$pNum}: Category select is required."])->withInput();
                        }
                    }
                } else {
                    if (empty($prod['item_id'])) {
                        return redirect()->back()->withErrors(["products" => "Product #{$pNum}: Product select is required."])->withInput();
                    }
                }

                $quantity = intval($prod['quantity'] ?? 0);
                if ($quantity < 1) {
                    return redirect()->back()->withErrors(["products" => "Product #{$pNum}: Quantity must be at least 1."])->withInput();
                }

                $buyingPrice = floatval($prod['buying_price'] ?? 0);
                if ($buyingPrice < 0) {
                    return redirect()->back()->withErrors(["products" => "Product #{$pNum}: Buying price must be a positive number."])->withInput();
                }

                $sellingPrice = floatval($prod['selling_price'] ?? 0);
                if ($sellingPrice < $buyingPrice) {
                    return redirect()->back()->withErrors(["products" => "Product #{$pNum}: The selling price must be greater than or equal to the buying price."])->withInput();
                }
            }

            $dateReceived = $request->input('date_received', date('Y-m-d'));

            DB::transaction(function () use ($products, $user, $dateReceived) {
                foreach ($products as $prod) {
                    $createNew = filter_var($prod['create_new_product'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $createNewCategory = filter_var($prod['create_new_category'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $buyingPrice = floatval($prod['buying_price'] ?? 0);
                    $sellingPrice = floatval($prod['selling_price'] ?? 0);
                    $quantity = intval($prod['quantity'] ?? 0);

                    if ($createNew) {
                        if ($createNewCategory) {
                            $categoryName = trim($prod['new_category_name']);
                            $category = \App\Models\Category::where('is_admin_category', false)
                                ->where('category_name', $categoryName)->first();

                            if (!$category) {
                                $category = \App\Models\Category::create([
                                    'category_name'     => $categoryName,
                                    'is_admin_category' => false,
                                    'shop_id'           => null,
                                ]);
                            }
                            $categoryId = $category->id;
                        } else {
                            $categoryId = $prod['category_id'];
                        }

                        $item = \App\Models\Item::create([
                            'item_name'     => $prod['new_item_name'],
                            'category_id'   => $categoryId,
                            'unit_id'       => !empty($prod['unit_id']) ? (int)$prod['unit_id'] : null,
                            'brand'         => $prod['brand'] ?? null,
                            'model'         => $prod['model'] ?? null,
                            'specification' => $prod['specification'] ?? null,
                            'is_admin_item' => false,
                            'shop_id'       => null,
                        ]);
                        $itemId = $item->id;
                    } else {
                        $itemId = $prod['item_id'];
                    }

                    // 1. Create/update Main Stock reference record
                    $stockService = app(\App\Services\MainStoreStockService::class);
                    $msResult = $stockService->processStockAddition(
                        (int) $itemId,
                        (int) $quantity,
                        (float) (0.5 * $buyingPrice),
                        (float) $buyingPrice,
                        $dateReceived,
                        $user->id,
                        'Owner stock added directly to shop',
                        true
                    );
                    $mainStock = $msResult['main_stock'];

                    // 2. Create Stock Transfer record (status = received)
                    $transfer = \App\Models\StockTransfer::create([
                        'from_store'    => 'Main Warehouse',
                        'to_shop'       => $user->shop_id,
                        'approved_by'   => $user->id,
                        'transfer_date' => $dateReceived,
                        'status'        => 'received',
                    ]);

                    // 3. Create Stock Transfer Item
                    \App\Models\StockTransferItem::create([
                        'transfer_id'   => $transfer->id,
                        'item_id'       => $itemId,
                        'quantity'      => $quantity,
                        'buying_price'  => 0.5 * $buyingPrice,
                        'selling_price' => $buyingPrice,
                        'status'        => 'received',
                        'received_by'   => $user->id,
                        'received_at'   => now(),
                    ]);

                    // 4. Create Shop Stock entry (is_admin_stock = false)
                    $stock = ShopStock::create([
                        'shop_id'            => $user->shop_id,
                        'item_id'            => $itemId,
                        'buying_price'       => $buyingPrice,
                        'selling_price'      => $sellingPrice,
                        'quantity'           => $quantity,
                        'remaining_quantity' => $quantity,
                        'low_stock_alert'    => 1,
                        'date_received'      => $dateReceived,
                        'is_price_pending'   => false,
                        'is_sellable'        => true,
                        'is_admin_stock'     => false,
                    ]);

                    // 5. Create Stock Log entry
                    \App\Models\StockLog::create([
                        'item_id'          => $stock->item_id,
                        'from_location'    => 'Supplier (Owner)',
                        'to_location'      => $user->shop->shop_name,
                        'quantity'         => $stock->quantity,
                        'transaction_type' => 'STOCK_RECEIVED',
                        'performed_by'     => $user->id,
                        'date'             => $stock->date_received,
                        'notes'            => 'Owner stock added directly to shop by authorized admin',
                        'is_admin_stock'   => false,
                    ]);

                    // 6. Notify sellers of this shop
                    $itemObj = \App\Models\Item::findOrFail($itemId);
                    $sellers = \App\Models\User::where('shop_id', $user->shop_id)
                        ->where('role', 'seller')
                        ->get();
                    foreach ($sellers as $seller) {
                        \App\Models\Notification::create([
                            'user_id' => $seller->id,
                            'title'   => 'New Shop Stock Added',
                            'message' => "Stock added directly for \"{$itemObj->item_name}\" (Qty: {$stock->quantity}) as Owner Stock.",
                        ]);
                    }

                    // Notify owners of this stock addition
                    $owners = \App\Models\User::whereIn('role', ['owner', 'system_admin'])->get();
                    foreach ($owners as $owner) {
                        \App\Models\Notification::create([
                            'user_id' => $owner->id,
                            'title'   => 'Owner Stock Added by Admin',
                            'message' => "Shop Admin \"{$user->name}\" added new owner stock for \"{$itemObj->item_name}\" (Qty: {$stock->quantity}) directly to shop \"{$user->shop->shop_name}\".",
                        ]);
                    }
                }
            });

            return redirect()->route('shop-stock.index')
                ->with('success', 'Owner stocks added and recorded to main store reference successfully.');
        }

        // Backward compatible flat version
        $createNew = $request->boolean('create_new_product');
        $createNewCategory = $request->boolean('create_new_category');

        if ($createNew) {
            if ($createNewCategory) {
                $rules = [
                    'new_item_name'     => 'required|string|max:150',
                    'new_category_name' => 'required|string|max:100',
                    'brand'             => 'nullable|string|max:100',
                    'model'             => 'nullable|string|max:100',
                    'specification'     => 'nullable|string',
                    'buying_price'      => 'required|numeric|min:0',
                    'selling_price'     => 'required|numeric|min:' . $request->input('buying_price', 0),
                    'quantity'          => 'required|integer|min:1',
                    'date_received'     => 'required|date',
                ];
            } else {
                $rules = [
                    'new_item_name' => 'required|string|max:150',
                    'category_id'   => 'required|exists:categories,id',
                    'brand'         => 'nullable|string|max:100',
                    'model'         => 'nullable|string|max:100',
                    'specification' => 'nullable|string',
                    'buying_price'  => 'required|numeric|min:0',
                    'selling_price' => 'required|numeric|min:' . $request->input('buying_price', 0),
                    'quantity'      => 'required|integer|min:1',
                    'date_received' => 'required|date',
                ];
            }
        } else {
            $rules = [
                'item_id'       => 'required|exists:items,id',
                'buying_price'  => 'required|numeric|min:0',
                'selling_price' => 'required|numeric|min:' . $request->input('buying_price', 0),
                'quantity'      => 'required|integer|min:1',
                'date_received' => 'required|date',
            ];
        }

        $request->validate($rules, [
            'selling_price.min' => 'The selling price must be greater than or equal to the buying price.',
        ]);

        return DB::transaction(function () use ($request, $user, $createNew, $createNewCategory) {
            if ($createNew) {
                if ($createNewCategory) {
                    $categoryName = trim($request->new_category_name);
                    $category = \App\Models\Category::where('is_admin_category', false)
                        ->where('category_name', $categoryName)->first();

                    if (!$category) {
                        $category = \App\Models\Category::create([
                            'category_name'     => $categoryName,
                            'is_admin_category' => false,
                            'shop_id'           => null,
                        ]);
                    }
                    $categoryId = $category->id;
                } else {
                    $categoryId = $request->category_id;
                }

                $item = \App\Models\Item::create([
                    'item_name'     => $request->new_item_name,
                    'category_id'   => $categoryId,
                    'brand'         => $request->brand,
                    'model'         => $request->model,
                    'specification' => $request->specification,
                    'is_admin_item' => false,
                    'shop_id'       => null,
                ]);
                $itemId = $item->id;
            } else {
                $itemId = $request->item_id;
            }

            // 1. Create/update Main Stock reference record
            $stockService = app(\App\Services\MainStoreStockService::class);
            $msResult = $stockService->processStockAddition(
                (int) $itemId,
                (int) $request->quantity,
                (float) (0.5 * $request->buying_price),
                (float) $request->buying_price,
                $request->date_received,
                $user->id,
                'Owner stock added directly to shop',
                true
            );
            $mainStock = $msResult['main_stock'];

            // 2. Create Stock Transfer record (status = received)
            $transfer = \App\Models\StockTransfer::create([
                'from_store'    => 'Main Warehouse',
                'to_shop'       => $user->shop_id,
                'approved_by'   => $user->id,
                'transfer_date' => $request->date_received,
                'status'        => 'received',
            ]);

            // 3. Create Stock Transfer Item
            \App\Models\StockTransferItem::create([
                'transfer_id'   => $transfer->id,
                'item_id'       => $itemId,
                'quantity'      => $request->quantity,
                'buying_price'  => 0.5 * $request->buying_price,
                'selling_price' => $request->buying_price,
                'status'        => 'received',
                'received_by'   => $user->id,
                'received_at'   => now(),
            ]);

            // 4. Create Shop Stock entry (is_admin_stock = false)
            $stock = ShopStock::create([
                'shop_id'            => $user->shop_id,
                'item_id'            => $itemId,
                'buying_price'       => $request->buying_price,
                'selling_price'      => $request->selling_price,
                'quantity'           => $request->quantity,
                'remaining_quantity' => $request->quantity,
                'low_stock_alert'    => 1,
                'date_received'      => $request->date_received,
                'is_price_pending'   => false,
                'is_sellable'        => true,
                'is_admin_stock'     => false,
            ]);

            // 5. Create Stock Log entry
            \App\Models\StockLog::create([
                'item_id'          => $stock->item_id,
                'from_location'    => 'Supplier (Owner)',
                'to_location'      => $user->shop->shop_name,
                'quantity'         => $stock->quantity,
                'transaction_type' => 'STOCK_RECEIVED',
                'performed_by'     => $user->id,
                'date'             => $stock->date_received,
                'notes'            => 'Owner stock added directly to shop by authorized admin',
                'is_admin_stock'   => false,
            ]);

            // 6. Notify sellers of this shop
            $itemObj = \App\Models\Item::findOrFail($itemId);
            $sellers = \App\Models\User::where('shop_id', $user->shop_id)
                ->where('role', 'seller')
                ->get();
            foreach ($sellers as $seller) {
                \App\Models\Notification::create([
                    'user_id' => $seller->id,
                    'title'   => 'New Shop Stock Added',
                    'message' => "Stock added directly for \"{$itemObj->item_name}\" (Qty: {$stock->quantity}) as Owner Stock.",
                ]);
            }

            // Notify owners of this stock addition
            $owners = \App\Models\User::whereIn('role', ['owner', 'system_admin'])->get();
            foreach ($owners as $owner) {
                \App\Models\Notification::create([
                    'user_id' => $owner->id,
                    'title'   => 'Owner Stock Added by Admin',
                    'message' => "Shop Admin \"{$user->name}\" added new owner stock for \"{$itemObj->item_name}\" (Qty: {$stock->quantity}) directly to shop \"{$user->shop->shop_name}\".",
                ]);
            }

            return redirect()->route('shop-stock.index')
                ->with('success', 'Owner stock added and recorded to main store reference successfully.');
        });
    }

    public function show(ShopStock $shopStock)
    {
        $shopStock->load('item.category', 'shop');
        return view('shop-stock.show', compact('shopStock'));
    }

    public function updateAlert(Request $request, ShopStock $shopStock)
    {
        $request->validate([
            'low_stock_alert' => 'required|integer|min:1',
        ]);
        $shopStock->update(['low_stock_alert' => $request->low_stock_alert]);
        return back()->with('success', 'Low stock alert threshold updated.');
    }

    public function updatePrice(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !$user->isShopAdmin()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            abort(403);
        }

        $request->validate([
            'selling_price' => 'required|numeric|min:' . $shopStock->buying_price,
        ], [
            'selling_price.min' => 'The selling price must be greater than or equal to the buying price (TZS ' . number_format($shopStock->buying_price) . ').',
        ]);

        $itemName = $shopStock->item?->item_name ?? 'Item';
        $isIndependent = \App\Models\Setting::get('store_pricing_mode', 'INDEPENDENT') === 'INDEPENDENT';

        // Target all batches for this shop and item
        $stocksToUpdate = ShopStock::where('shop_id', $shopStock->shop_id)
            ->where('item_id', $shopStock->item_id)
            ->get();

        if ($user->isShopAdmin()) {
            if ($shopStock->is_admin_stock || $isIndependent) {
                // Admin price update is direct for admin stock or in INDEPENDENT mode, bypassing owner approval
                foreach ($stocksToUpdate as $st) {
                    $st->update([
                        'selling_price' => $request->selling_price,
                        'is_price_pending' => false,
                        'pending_selling_price' => null,
                        'is_sellable' => true,
                    ]);
                }

                // Notify all sellers of this shop
                $sellers = \App\Models\User::where('shop_id', $shopStock->shop_id)
                    ->where('role', 'seller')
                    ->get();
                foreach ($sellers as $seller) {
                    \App\Models\Notification::create([
                        'user_id' => $seller->id,
                        'title'   => 'Shop Stock Price Updated',
                        'message' => "Admin has updated the selling price for \"{$itemName}\" to: TZS " . number_format($request->selling_price, 2),
                    ]);
                }

                $msg = 'Selling price updated and item unlocked successfully.';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => true, 'message' => $msg]);
                }
                return back()->with('success', $msg);
            }

            // Admin update is pending Owner approval in DEPENDENT mode
            foreach ($stocksToUpdate as $st) {
                $st->update([
                    'is_price_pending' => true,
                    'pending_selling_price' => $request->selling_price,
                ]);
            }

            // Notify all owners
            $owners = \App\Models\User::whereIn('role', ['owner', 'system_admin'])->get();
            foreach ($owners as $owner) {
                \App\Models\Notification::create([
                    'user_id' => $owner->id,
                    'title'   => 'Shop Price Change Pending',
                    'message' => "Admin {$user->name} updated the selling price for \"{$itemName}\" in {$shopStock->shop->shop_name} to: TZS " . number_format($request->selling_price, 2) . ". Pending owner approval.",
                ]);
            }

            $msg = 'Selling price update is pending owner approval.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }
            return back()->with('success', $msg);
        }

        // Owner update is direct
        foreach ($stocksToUpdate as $st) {
            $st->update([
                'selling_price' => $request->selling_price,
                'is_price_pending' => false,
                'pending_selling_price' => null,
                'is_sellable' => true,
            ]);
        }

        // Notify all sellers of this shop
        $sellers = \App\Models\User::where('shop_id', $shopStock->shop_id)
            ->where('role', 'seller')
            ->get();
        foreach ($sellers as $seller) {
            \App\Models\Notification::create([
                'user_id' => $seller->id,
                'title'   => 'Shop Stock Price Updated',
                'message' => "Owner has updated the selling price for \"{$itemName}\" to: TZS " . number_format($request->selling_price, 2),
            ]);
        }

        $msg = 'Selling price updated successfully.';
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function approvePrice(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !$user->isShopAdmin()) {
            abort(403, 'Unauthorized.');
        }

        if ($user->isShopAdmin() && $shopStock->shop_id !== $user->shop_id) {
            abort(403, 'Unauthorized shop.');
        }

        if ($shopStock->is_price_pending) {
            $request->validate([
                'selling_price' => 'nullable|numeric|min:' . $shopStock->buying_price,
            ], [
                'selling_price.min' => 'The selling price must be greater than or equal to the buying price (TZS ' . number_format($shopStock->buying_price) . ').',
            ]);

            $newPrice = $request->filled('selling_price') ? floatval($request->selling_price) : $shopStock->pending_selling_price;

            if ($newPrice < $shopStock->buying_price) {
                $errMsg = 'The selling price must be greater than or equal to the buying price (TZS ' . number_format($shopStock->buying_price) . ').';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errMsg,
                        'errors'  => ['selling_price' => [$errMsg]],
                    ], 422);
                }
                return back()->withInput()->withErrors([
                    'selling_price' => $errMsg,
                ]);
            }

            ShopStock::where('shop_id', $shopStock->shop_id)
                ->where('item_id', $shopStock->item_id)
                ->where('is_admin_stock', (bool) $shopStock->is_admin_stock)
                ->update([
                    'selling_price'         => $newPrice,
                    'is_price_pending'      => false,
                    'pending_selling_price' => null,
                    'is_sellable'           => true,
                ]);

            // Notify all sellers of this shop
            $sellers = \App\Models\User::where('shop_id', $shopStock->shop_id)
                ->where('role', 'seller')
                ->get();
            $itemName = $shopStock->item?->item_name ?? 'Item';
            foreach ($sellers as $seller) {
                \App\Models\Notification::create([
                    'user_id' => $seller->id,
                    'title'   => 'Shop Stock Price Approved',
                    'message' => "The selling price update for \"{$itemName}\" has been approved to: TZS " . number_format($newPrice, 2),
                ]);
            }

            // Notify other roles of approval
            if ($user->isShopAdmin()) {
                $owners = \App\Models\User::whereIn('role', ['owner', 'system_admin'])->get();
                foreach ($owners as $owner) {
                    \App\Models\Notification::create([
                        'user_id' => $owner->id,
                        'title'   => 'Shop Price Change Approved by Admin',
                        'message' => "Admin {$user->name} approved the selling price change for \"{$itemName}\" to TZS " . number_format($newPrice, 2) . " in {$shopStock->shop->shop_name}.",
                    ]);
                }
            } else {
                $admins = \App\Models\User::where('shop_id', $shopStock->shop_id)->where('role', 'shop_admin')->get();
                foreach ($admins as $admin) {
                    \App\Models\Notification::create([
                        'user_id' => $admin->id,
                        'title'   => 'Shop Price Change Approved by Owner',
                        'message' => "Owner approved the selling price change for \"{$itemName}\" to TZS " . number_format($newPrice, 2) . " in {$shopStock->shop->shop_name}.",
                    ]);
                }
            }

            $successMsg = 'Shop stock price approved successfully.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => $successMsg]);
            }
            return back()->with('success', $successMsg);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'No pending price change found.'], 422);
        }
        return back()->with('error', 'No pending price change found.');
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [
            'Item Name',
            'Category Name',
            'Brand',
            'Model',
            'Specification',
            'Buying Price',
            'Selling Price',
            'Quantity',
            'Date Received'
        ];
        
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }
        
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        
        $sample = [
            'Wireless Mouse M170',
            'Computer Accessories',
            'Logitech',
            'M170',
            '2.4GHz wireless, 10m range, USB nano receiver',
            '15000',
            '25000',
            '10',
            date('Y-m-d')
        ];
        foreach ($sample as $colIndex => $val) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '2', $val);
        }
        
        foreach (range(1, 9) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        
        $writer = new Xlsx($spreadsheet);
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'shop_stock_import_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    public function exportAvailableStock(Request $request)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !$user->isShopAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $shopId = $user->isOwner() ? $request->get('shop_id', null) : $user->shop_id;

        $query = ShopStock::with('item.category', 'shop');

        if ($shopId) {
            $query->where('shop_id', $shopId);
        }

        if ($user->isOwner()) {
            $query->where('is_admin_stock', false);
        }

        $stocks = $query->latest()->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [
            'Item Name',
            'Category Name',
            'Brand',
            'Model',
            'Specification',
            'Buying Price',
            'Selling Price',
            'Quantity',
            'Date Received'
        ];
        
        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }
        
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        
        $rowNumber = 2;
        foreach ($stocks as $st) {
            $qty = $st->remaining_quantity;
            if ($qty <= 0) {
                continue;
            }

            $item = $st->item;
            $sheet->setCellValue('A' . $rowNumber, $item ? $item->item_name : '');
            $sheet->setCellValue('B' . $rowNumber, ($item && $item->category) ? $item->category->category_name : '');
            $sheet->setCellValue('C' . $rowNumber, $item ? $item->brand : '');
            $sheet->setCellValue('D' . $rowNumber, $item ? $item->model : '');
            $sheet->setCellValue('E' . $rowNumber, $item ? $item->specification : '');
            $sheet->setCellValue('F' . $rowNumber, $st->buying_price);
            $sheet->setCellValue('G' . $rowNumber, $st->selling_price);
            $sheet->setCellValue('H' . $rowNumber, $qty);
            $sheet->setCellValue('I' . $rowNumber, $st->date_received ? $st->date_received->format('Y-m-d') : date('Y-m-d'));
            $rowNumber++;
        }
        
        foreach (range(1, 9) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        
        $writer = new Xlsx($spreadsheet);
        
        $shop = $shopId ? Shop::find($shopId) : null;
        $shopSlug = $shop ? \Illuminate\Support\Str::slug($shop->shop_name, '_') : 'all_shops';
        $filename = "available_shop_stock_{$shopSlug}_" . date('Y-m-d') . ".xlsx";
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0'
        ]);
    }

    public function import(Request $request)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !$user->isShopAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $rules = [
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ];

        if ($user->isOwner()) {
            $rules['shop_id'] = 'required|exists:shops,id';
        }

        if ($user->isShopAdmin() && $user->allow_stock_addition) {
            $rules['stock_type'] = 'required|in:admin,owner';
        }

        $request->validate($rules);

        $shopId = $user->isOwner() ? $request->shop_id : $user->shop_id;
        $shop = Shop::findOrFail($shopId);
        
        $isShopAdminOwnerStock = false;
        if ($user->isShopAdmin() && $user->allow_stock_addition && $request->get('stock_type') === 'owner') {
            $isShopAdminOwnerStock = true;
        }

        $isAdminStock = $user->isShopAdmin() && !$isShopAdminOwnerStock;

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
            'item_name' => ['item name', 'product name', 'item', 'product', 'name'],
            'category_name' => ['category name', 'category', 'category_name'],
            'brand' => ['brand'],
            'model' => ['model'],
            'specification' => ['specification', 'specifications', 'specification details', 'specs'],
            'buying_price' => ['buying price', 'buying_price', 'buy price', 'cost', 'cost price', 'buying'],
            'selling_price' => ['selling price', 'selling_price', 'sell price', 'retail price', 'selling'],
            'quantity' => ['quantity', 'qty', 'stocked_quantity', 'amount', 'count'],
            'date_received' => ['date received', 'date_received', 'date', 'received date'],
        ];

        $indices = [];
        $missingRequired = [];
        $requiredKeys = ['item_name', 'buying_price', 'selling_price', 'quantity'];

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

            $rowNum = $i + 1; // Excel row number (1-based)
            
            $itemName = isset($row[$indices['item_name']]) ? trim($row[$indices['item_name']]) : '';
            if (empty($itemName)) {
                $errors[] = "Row {$rowNum}: Item Name is required.";
                continue;
            }

            // Check if item exists (either standard or admin item for this shop)
            $item = Item::where('item_name', $itemName)
                ->where(function($q) use ($shopId) {
                    $q->where('is_admin_item', false)
                      ->orWhere(function($sq) use ($shopId) {
                          $sq->where('is_admin_item', true)
                             ->where('shop_id', $shopId);
                      });
                })
                ->first();
            
            $categoryName = $indices['category_name'] !== -1 && isset($row[$indices['category_name']]) ? trim($row[$indices['category_name']]) : '';
            if (!$item && empty($categoryName)) {
                $errors[] = "Row {$rowNum}: Product \"{$itemName}\" is new, but Category Name is missing. A category is required to create a new product.";
                continue;
            }

            $buyingPriceStr = isset($row[$indices['buying_price']]) ? trim($row[$indices['buying_price']]) : '';
            $buyingPrice = floatval(str_replace([',', 'TZS', 'tzs', ' '], '', $buyingPriceStr));
            if (!is_numeric(str_replace([',', ' '], '', $buyingPriceStr)) || $buyingPrice < 0) {
                $errors[] = "Row {$rowNum}: Buying Price must be a positive number.";
            }

            $sellingPriceStr = isset($row[$indices['selling_price']]) ? trim($row[$indices['selling_price']]) : '';
            $sellingPrice = floatval(str_replace([',', 'TZS', 'tzs', ' '], '', $sellingPriceStr));
            if (!is_numeric(str_replace([',', ' '], '', $sellingPriceStr)) || $sellingPrice < 0) {
                $errors[] = "Row {$rowNum}: Selling Price must be a positive number.";
            } elseif ($sellingPrice < $buyingPrice) {
                $errors[] = "Row {$rowNum}: Selling Price (TZS " . number_format($sellingPrice) . ") must be greater than or equal to Buying Price (TZS " . number_format($buyingPrice) . ").";
            }

            $quantityStr = isset($row[$indices['quantity']]) ? trim($row[$indices['quantity']]) : '';
            $quantity = intval(str_replace([',', ' '], '', $quantityStr));
            if (!is_numeric(str_replace([',', ' '], '', $quantityStr)) || $quantity < 1) {
                $errors[] = "Row {$rowNum}: Quantity must be a positive integer (minimum 1).";
            }

            // Date parsing
            $dateReceived = now()->toDateString();
            if ($indices['date_received'] !== -1 && isset($row[$indices['date_received']])) {
                $dateVal = trim($row[$indices['date_received']]);
                if (!empty($dateVal)) {
                    if (is_numeric($dateVal) && $dateVal > 40000 && $dateVal < 60000) {
                        try {
                            $dateReceived = Date::excelToDateTimeObject($dateVal)->format('Y-m-d');
                        } catch (\Exception $e) {
                            $dateReceived = now()->toDateString();
                        }
                    } else {
                        $parsedDate = strtotime(str_replace('/', '-', $dateVal));
                        if ($parsedDate !== false) {
                            $dateReceived = date('Y-m-d', $parsedDate);
                        } else {
                            $errors[] = "Row {$rowNum}: Date Received \"{$dateVal}\" is not a valid date format.";
                        }
                    }
                }
            }

            if (empty($errors)) {
                $importData[] = [
                    'item_name' => $itemName,
                    'category_name' => $categoryName,
                    'brand' => $indices['brand'] !== -1 && isset($row[$indices['brand']]) ? trim($row[$indices['brand']]) : null,
                    'model' => $indices['model'] !== -1 && isset($row[$indices['model']]) ? trim($row[$indices['model']]) : null,
                    'specification' => $indices['specification'] !== -1 && isset($row[$indices['specification']]) ? trim($row[$indices['specification']]) : null,
                    'buying_price' => $buyingPrice,
                    'selling_price' => $sellingPrice,
                    'quantity' => $quantity,
                    'date_received' => $dateReceived,
                    'item_object' => $item,
                ];
            }
        }

        if (!empty($errors)) {
            return back()->with('import_errors', $errors);
        }

        // Second pass: database insertion in transaction
        try {
            DB::transaction(function () use ($importData, $shopId, $shop, $isAdminStock, $isShopAdminOwnerStock, $user) {
                foreach ($importData as $data) {
                    $item = $data['item_object'];

                    if (!$item) {
                        // Find category (either standard or admin category for this shop)
                        $category = Category::where('category_name', $data['category_name'])
                            ->where(function($q) use ($shopId) {
                                $q->where('is_admin_category', false)
                                  ->orWhere(function($sq) use ($shopId) {
                                      $sq->where('is_admin_category', true)
                                         ->where('shop_id', $shopId);
                                  });
                            })
                            ->first();

                        if (!$category) {
                            $category = Category::create([
                                'category_name' => $data['category_name'],
                                'is_admin_category' => $isAdminStock,
                                'shop_id' => $isAdminStock ? $shopId : null,
                            ]);
                        }

                        $item = Item::create([
                            'item_name' => $data['item_name'],
                            'category_id' => $category->id,
                            'brand' => $data['brand'],
                            'model' => $data['model'],
                            'specification' => $data['specification'],
                            'is_admin_item' => $isAdminStock,
                            'shop_id' => $isAdminStock ? $shopId : null,
                        ]);
                    }

                    if ($isShopAdminOwnerStock) {
                        // 1. Create/update Main Stock reference record
                        $stockService = app(\App\Services\MainStoreStockService::class);
                        $msResult = $stockService->processStockAddition(
                            (int) $item->id,
                            (int) $data['quantity'],
                            (float) (0.5 * $data['buying_price']),
                            (float) $data['buying_price'],
                            $data['date_received'],
                            $user->id,
                            'Owner stock added directly to shop via Excel',
                            true
                        );
                        $mainStock = $msResult['main_stock'];

                        // 2. Create Stock Transfer record (status = received)
                        $transfer = \App\Models\StockTransfer::create([
                            'from_store'    => 'Main Warehouse',
                            'to_shop'       => $shopId,
                            'approved_by'   => $user->id,
                            'transfer_date' => $data['date_received'],
                            'status'        => 'received',
                        ]);

                        // 3. Create Stock Transfer Item
                        \App\Models\StockTransferItem::create([
                            'transfer_id'   => $transfer->id,
                            'item_id'       => $item->id,
                            'quantity'      => $data['quantity'],
                            'buying_price'  => 0.5 * $data['buying_price'],
                            'selling_price' => $data['buying_price'],
                            'status'        => 'received',
                            'received_by'   => $user->id,
                            'received_at'   => now(),
                        ]);
                    }

                    $stock = ShopStock::create([
                        'shop_id' => $shopId,
                        'item_id' => $item->id,
                        'buying_price' => $data['buying_price'],
                        'selling_price' => $data['selling_price'],
                        'quantity' => $data['quantity'],
                        'remaining_quantity' => $data['quantity'],
                        'low_stock_alert' => 1,
                        'date_received' => $data['date_received'],
                        'is_price_pending' => false,
                        'is_sellable' => true,
                        'is_admin_stock' => $isAdminStock,
                    ]);

                    StockLog::create([
                        'item_id' => $item->id,
                        'from_location' => $isAdminStock ? 'Supplier (Admin)' : ($isShopAdminOwnerStock ? 'Supplier (Owner)' : 'Supplier'),
                        'to_location' => $shop->shop_name,
                        'quantity' => $data['quantity'],
                        'transaction_type' => 'STOCK_RECEIVED',
                        'performed_by' => $user->id,
                        'date' => $data['date_received'],
                        'notes' => $isShopAdminOwnerStock ? 'Owner stock added directly to shop by authorized admin (Excel)' : 'Imported from Excel',
                        'is_admin_stock' => $isAdminStock,
                    ]);
                }
            });

            // Send consolidated notification to shop staff and owners
            $roleLabel = $user->isOwner() ? 'Owner' : 'Admin';
            $sellers = User::where('shop_id', $shopId)->where('role', 'seller')->get();
            foreach ($sellers as $seller) {
                Notification::create([
                    'user_id' => $seller->id,
                    'title'   => $isShopAdminOwnerStock ? 'New Shop Stock Added' : 'New Stock Uploaded',
                    'message' => $isShopAdminOwnerStock 
                        ? "Stock added directly from Excel as Owner Stock." 
                        : "{$roleLabel} has imported " . count($importData) . " new stock batches from an Excel sheet to the shop.",
                ]);
            }
            
            if ($isShopAdminOwnerStock) {
                $owners = User::whereIn('role', ['owner', 'system_admin'])->get();
                foreach ($owners as $owner) {
                    Notification::create([
                        'user_id' => $owner->id,
                        'title'   => 'Owner Stock Added by Admin (Excel)',
                        'message' => "Shop Admin \"{$user->name}\" added " . count($importData) . " owner stock batches directly to shop \"{$shop->shop_name}\" via Excel import.",
                    ]);
                }
            } elseif ($user->isOwner()) {
                $admins = User::where('shop_id', $shopId)->where('role', 'shop_admin')->get();
                foreach ($admins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'title'   => 'New Stock Uploaded by Owner',
                        'message' => "Owner has imported " . count($importData) . " new stock batches from an Excel sheet to your shop.",
                    ]);
                }
            }

        } catch (\Exception $e) {
            return back()->with('error', 'An error occurred during DB transaction import: ' . $e->getMessage());
        }

        return redirect()->route('shop-stock.index', ['shop_id' => $shopId])
            ->with('success', 'Successfully imported ' . count($importData) . ' stock items.');
    }

    public function edit(ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !($user->isShopAdmin() && $user->shop_id == $shopStock->shop_id)) {
            abort(403, 'Unauthorized.');
        }

        $shopStock->load('item.category');
        return view('shop-stock.edit', compact('shopStock'));
    }

    public function update(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !($user->isShopAdmin() && $user->shop_id == $shopStock->shop_id)) {
            abort(403, 'Unauthorized.');
        }

        $itemName = $shopStock->item?->item_name ?? 'Item';
        $shopName = $shopStock->shop?->shop_name ?? 'Shop';

        // ── OWNER EDITING STOCK ──────────────────────────────────────────────
        if ($user->isOwner()) {
            $rules = [
                'buying_price'       => 'required|numeric|min:0',
                'selling_price'      => 'required|numeric|min:0|gte:buying_price',
                'date_received'      => 'required|date',
                'quantity'           => 'required|integer|min:1|gte:remaining_quantity',
                'remaining_quantity' => 'required|integer|min:0|lte:quantity',
            ];

            $request->validate($rules, [
                'selling_price.gte'      => 'The selling price must be greater than or equal to the buying price.',
                'quantity.min'           => 'Stocked quantity cannot be zero (must be at least 1).',
                'quantity.gte'           => 'Stocked quantity must be greater than or equal to remaining quantity.',
                'remaining_quantity.lte' => 'Remaining quantity cannot be greater than stocked quantity.',
            ]);

            $oldBp = floatval($shopStock->buying_price);
            $oldSp = floatval($shopStock->selling_price);
            $oldQty = intval($shopStock->remaining_quantity);
            $newQty = intval($request->remaining_quantity);
            $oldInitialQty = intval($shopStock->quantity);
            $newInitialQty = intval($request->quantity);
            $diff = $newQty - $oldQty;

            $shopStock->update([
                'buying_price'       => $request->buying_price,
                'selling_price'      => $request->selling_price,
                'remaining_quantity' => $newQty,
                'quantity'           => $newInitialQty,
                'date_received'      => $request->date_received,
            ]);

            $changes = [];
            if ($oldBp != floatval($request->buying_price)) {
                $changes[] = "BP: TZS " . number_format($oldBp) . " -> TZS " . number_format($request->buying_price);
            }
            if ($oldSp != floatval($request->selling_price)) {
                $changes[] = "SP: TZS " . number_format($oldSp) . " -> TZS " . number_format($request->selling_price);
            }
            if ($oldQty != $newQty) {
                $changes[] = "Qty: {$oldQty} -> {$newQty}";
            }
            $changeSummary = !empty($changes) ? implode(', ', $changes) : 'Stock details updated';

            // 1. Log Activity
            StockLog::create([
                'item_id'          => $shopStock->item_id,
                'from_location'    => $shopName,
                'to_location'      => $shopName,
                'quantity'         => abs($diff),
                'transaction_type' => 'ADJUSTMENT',
                'performed_by'     => $user->id,
                'date'             => now(),
                'notes'            => "Owner updated shop stock batch #{$shopStock->id} ({$itemName}): {$changeSummary}",
                'is_admin_stock'   => $shopStock->is_admin_stock,
            ]);

            // 2. Notify Shop Admins of this shop
            $admins = User::where('shop_id', $shopStock->shop_id)->where('role', 'shop_admin')->get();
            foreach ($admins as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'title'   => 'Shop Stock Updated by Owner',
                    'message' => "Owner {$user->name} updated stock batch #{$shopStock->id} (\"{$itemName}\") in {$shopName}. Changes: {$changeSummary}",
                ]);
            }

            return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                ->with('success', 'Shop stock updated successfully, activity recorded, and shop admin notified.');
        }

        // ── SHOP ADMIN EDITING STOCK ─────────────────────────────────────────
        if ($user->isShopAdmin()) {
            $rules = [
                'buying_price'       => 'required|numeric|min:0',
                'selling_price'      => 'required|numeric|min:0|gte:buying_price',
                'date_received'      => 'required|date',
                'quantity'           => 'required|integer|min:1|gte:remaining_quantity',
                'remaining_quantity' => 'required|integer|min:0|lte:quantity',
            ];

            $request->validate($rules, [
                'selling_price.gte'      => 'The selling price must be greater than or equal to the buying price.',
                'quantity.min'           => 'Stocked quantity cannot be zero (must be at least 1).',
                'quantity.gte'           => 'Stocked quantity must be greater than or equal to remaining quantity.',
                'remaining_quantity.lte' => 'Remaining quantity cannot be greater than stocked quantity.',
            ]);

            // Admin stock (is_admin_stock = true) is edited directly without owner approval or notification
            if ($shopStock->is_admin_stock) {
                $oldBp = floatval($shopStock->buying_price);
                $oldSp = floatval($shopStock->selling_price);
                $oldQty = intval($shopStock->remaining_quantity);
                $newQty = intval($request->remaining_quantity);
                $oldInitialQty = intval($shopStock->quantity);
                $newInitialQty = intval($request->quantity);
                $diff = $newQty - $oldQty;

                $shopStock->update([
                    'buying_price'          => $request->buying_price,
                    'selling_price'         => $request->selling_price,
                    'remaining_quantity'    => $newQty,
                    'quantity'              => $newInitialQty,
                    'date_received'         => $request->date_received,
                    'is_price_pending'      => false,
                    'pending_selling_price' => null,
                ]);

                $changes = [];
                if ($oldBp != floatval($request->buying_price)) {
                    $changes[] = "BP: TZS " . number_format($oldBp) . " -> TZS " . number_format($request->buying_price);
                }
                if ($oldSp != floatval($request->selling_price)) {
                    $changes[] = "SP: TZS " . number_format($oldSp) . " -> TZS " . number_format($request->selling_price);
                }
                if ($oldQty != $newQty) {
                    $changes[] = "Qty: {$oldQty} -> {$newQty}";
                }
                $changeSummary = !empty($changes) ? implode(', ', $changes) : 'Stock details updated';

                StockLog::create([
                    'item_id'          => $shopStock->item_id,
                    'from_location'    => $shopName,
                    'to_location'      => $shopName,
                    'quantity'         => abs($diff),
                    'transaction_type' => 'ADJUSTMENT',
                    'performed_by'     => $user->id,
                    'date'             => now(),
                    'notes'            => "Shop Admin updated admin stock batch #{$shopStock->id} ({$itemName}): {$changeSummary}",
                    'is_admin_stock'   => true,
                ]);

                return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                    ->with('success', 'Admin stock updated successfully.');
            }

            // Non-admin stock (Transferred from Main Store) requires Owner approval
            $priceChanged = floatval($request->selling_price) != floatval($shopStock->selling_price);
            $qtyChanged = intval($request->remaining_quantity) != intval($shopStock->remaining_quantity);

            if ($priceChanged || $qtyChanged) {
                $updateData = [];
                if ($priceChanged) {
                    $updateData['is_price_pending'] = true;
                    $updateData['pending_selling_price'] = $request->selling_price;
                }
                if ($qtyChanged) {
                    $updateData['pending_quantity_request'] = $request->remaining_quantity;
                    $updateData['pending_quantity_reason'] = 'Stock edit request submitted by admin';
                }

                $shopStock->update($updateData);

                // Notify Owners
                $owners = User::whereIn('role', ['owner', 'system_admin'])->get();
                foreach ($owners as $owner) {
                    Notification::create([
                        'user_id' => $owner->id,
                        'title'   => 'Shop Stock Change Pending Approval',
                        'message' => "Admin {$user->name} ({$shopName}) requested updates for \"{$itemName}\" (Batch #{$shopStock->id}): "
                            . ($priceChanged ? "Selling Price to TZS " . number_format($request->selling_price) . "; " : "")
                            . ($qtyChanged ? "Remaining Qty to {$request->remaining_quantity} " : "")
                            . ". Pending owner approval.",
                    ]);
                }

                return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                    ->with('success', 'Stock update request submitted to Owner for approval.');
            }

            return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                ->with('info', 'No changes detected.');
        }
    }

    public function destroy(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !($user->isShopAdmin() && $user->shop_id == $shopStock->shop_id)) {
            abort(403, 'Unauthorized.');
        }

        $itemName = $shopStock->item?->item_name ?? 'Product';
        $shopName = $shopStock->shop?->shop_name ?? 'Shop';

        // ── SHOP ADMIN DELETING STOCK ─────────────────────────────────────────
        if ($user->isShopAdmin()) {
            if (!$shopStock->is_admin_stock) {
                return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                    ->with('error', 'Shop Admins cannot delete stock transferred from the Main Store.');
            }

            if ($shopStock->quantity != $shopStock->remaining_quantity) {
                return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                    ->with('error', 'Cannot delete stock batch because some items have already been sold or modified.');
            }

            $itemId = $shopStock->item_id;
            $quantity = $shopStock->quantity;
            $shopId = $shopStock->shop_id;

            $shopStock->delete();

            StockLog::create([
                'item_id'          => $itemId,
                'from_location'    => $shopName,
                'to_location'      => 'Supplier (Deleted)',
                'quantity'         => $quantity,
                'transaction_type' => 'ADJUSTMENT',
                'performed_by'     => $user->id,
                'date'             => now(),
                'notes'            => "Shop Admin deleted admin stock batch #{$shopStock->id} (\"{$itemName}\").",
                'is_admin_stock'   => true,
            ]);

            return redirect()->route('shop-stock.index', ['shop_id' => $shopId])
                ->with('success', "Admin stock batch \"{$itemName}\" deleted permanently.");
        }

        // ── OWNER DELETING STOCK DIRECTLY ────────────────────────────────────
        if ($shopStock->quantity != $shopStock->remaining_quantity) {
            return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
                ->with('error', 'Cannot delete stock batch because some items have already been sold or modified.');
        }

        $itemId = $shopStock->item_id;
        $quantity = $shopStock->quantity;
        $shopId = $shopStock->shop_id;
        $isAdminStock = $shopStock->is_admin_stock;

        $shopStock->delete();

        // 1. Log Activity
        StockLog::create([
            'item_id'          => $itemId,
            'from_location'    => $shopName,
            'to_location'      => 'Supplier (Deleted)',
            'quantity'         => $quantity,
            'transaction_type' => 'ADJUSTMENT',
            'performed_by'     => Auth::id(),
            'date'             => now(),
            'notes'            => "Owner deleted shop stock batch #{$shopStock->id} (\"{$itemName}\").",
            'is_admin_stock'   => $isAdminStock,
        ]);

        // 2. Notify Shop Admins
        $admins = User::where('shop_id', $shopId)->where('role', 'shop_admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title'   => 'Shop Stock Deleted by Owner',
                'message' => "Owner {$user->name} deleted stock batch #{$shopStock->id} (\"{$itemName}\") from {$shopName}.",
            ]);
        }

        return redirect()->route('shop-stock.index', ['shop_id' => $shopId])
            ->with('success', 'Shop stock batch deleted successfully, logged, and shop admin notified.');
    }

    public function bulkDestroy(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'exists:shop_stocks,id',
        ]);

        $errors = [];
        $validStocks = [];

        foreach ($request->ids as $id) {
            $shopStock = ShopStock::with('item', 'shop')->find($id);
            if (!$shopStock) {
                continue;
            }

            $itemName = $shopStock->item?->item_name ?? 'Product';

            if (!$user->isOwner() && !($user->isShopAdmin() && $user->shop_id == $shopStock->shop_id)) {
                $errors[] = "Item '{$itemName}' (Batch #{$shopStock->id}): Unauthorized.";
                continue;
            }

            if ($user->isShopAdmin() && !$shopStock->is_admin_stock) {
                $errors[] = "Item '{$itemName}' (Batch #{$shopStock->id}): Shop Admins cannot delete stock transferred from the Main Store.";
                continue;
            }

            if ($shopStock->quantity != $shopStock->remaining_quantity) {
                $soldQty = max(0, $shopStock->quantity - $shopStock->remaining_quantity);
                $errors[] = "Item '{$itemName}' (Batch #{$shopStock->id}): {$soldQty} unit(s) have already been sold or modified.";
                continue;
            }

            $validStocks[] = $shopStock;
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Bulk deletion blocked! Some selected items cannot be processed:',
                'errors'  => $errors,
            ], 422);
        }

        if (empty($validStocks)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid stock items were selected.',
            ], 422);
        }

        // ── IF SHOP ADMIN: Delete Admin Stock Permanently ────────────────────
        if ($user->isShopAdmin()) {
            $deletedCount = 0;
            \DB::transaction(function () use ($validStocks, $user, &$deletedCount) {
                foreach ($validStocks as $shopStock) {
                    if ($shopStock->is_admin_stock) {
                        $itemId       = $shopStock->item_id;
                        $quantity     = $shopStock->quantity;
                        $shopName     = $shopStock->shop?->shop_name ?? 'Shop';
                        $itemName     = $shopStock->item?->item_name ?? 'Product';

                        $shopStock->delete();
                        $deletedCount++;

                        StockLog::create([
                            'item_id'          => $itemId,
                            'from_location'    => $shopName,
                            'to_location'      => 'Supplier (Deleted)',
                            'quantity'         => $quantity,
                            'transaction_type' => 'ADJUSTMENT',
                            'performed_by'     => $user->id,
                            'date'             => now(),
                            'notes'            => "Shop Admin deleted admin stock batch #{$shopStock->id} (\"{$itemName}\") via bulk delete.",
                            'is_admin_stock'   => true,
                        ]);
                    }
                }
            });

            return response()->json([
                'success'       => true,
                'message'       => "Successfully deleted {$deletedCount} admin stock batch(es).",
                'deleted_count' => $deletedCount,
            ]);
        }

        // ── IF OWNER: Perform Direct Bulk Deletion ──────────────────────────
        $deletedCount = 0;
        \DB::transaction(function () use ($validStocks, $user, &$deletedCount) {
            foreach ($validStocks as $shopStock) {
                $itemId       = $shopStock->item_id;
                $quantity     = $shopStock->quantity;
                $shopName     = $shopStock->shop?->shop_name ?? 'Shop';
                $shopId       = $shopStock->shop_id;
                $isAdminStock = $shopStock->is_admin_stock;
                $itemName     = $shopStock->item?->item_name ?? 'Product';

                $shopStock->delete();
                $deletedCount++;

                StockLog::create([
                    'item_id'          => $itemId,
                    'from_location'    => $shopName,
                    'to_location'      => 'Supplier (Deleted)',
                    'quantity'         => $quantity,
                    'transaction_type' => 'ADJUSTMENT',
                    'performed_by'     => $user->id,
                    'date'             => now(),
                    'notes'            => "Owner deleted shop stock batch #{$shopStock->id} (\"{$itemName}\") via bulk delete.",
                    'is_admin_stock'   => $isAdminStock,
                ]);

                $admins = User::where('shop_id', $shopId)->where('role', 'shop_admin')->get();
                foreach ($admins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'title'   => 'Shop Stock Deleted by Owner',
                        'message' => "Owner {$user->name} deleted stock batch #{$shopStock->id} (\"{$itemName}\") via bulk deletion.",
                    ]);
                }
            }
        });

        return response()->json([
            'success'       => true,
            'message'       => "Successfully deleted {$deletedCount} stock batch(es), logged, and admins notified.",
            'deleted_count' => $deletedCount,
        ]);
    }

    public function approveDelete(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }

        if (!$shopStock->is_delete_pending) {
            return back()->with('error', 'No pending delete request for this item.');
        }

        $itemId = $shopStock->item_id;
        $quantity = $shopStock->quantity;
        $shopName = $shopStock->shop?->shop_name ?? 'Shop';
        $shopId = $shopStock->shop_id;
        $isAdminStock = $shopStock->is_admin_stock;
        $itemName = $shopStock->item?->item_name ?? 'Product';
        $reason = $shopStock->pending_delete_reason;

        $shopStock->delete();

        StockLog::create([
            'item_id'          => $itemId,
            'from_location'    => $shopName,
            'to_location'      => 'Supplier (Deleted)',
            'quantity'         => $quantity,
            'transaction_type' => 'ADJUSTMENT',
            'performed_by'     => Auth::id(),
            'date'             => now(),
            'notes'            => "Owner approved deletion request for stock batch #{$shopStock->id} (\"{$itemName}\") (Reason: {$reason})",
            'is_admin_stock'   => $isAdminStock,
        ]);

        $admins = User::where('shop_id', $shopId)->where('role', 'shop_admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title'   => 'Stock Deletion Request Approved',
                'message' => "The owner approved your request to delete stock batch #{$shopStock->id} (\"{$itemName}\"). Item removed.",
            ]);
        }

        return back()->with('success', 'Stock batch deletion request approved and item removed.');
    }

    public function rejectDelete(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }

        if (!$shopStock->is_delete_pending) {
            return back()->with('error', 'No pending delete request for this item.');
        }

        $shopStock->update([
            'is_delete_pending'     => false,
            'pending_delete_reason' => null,
        ]);

        $admins = User::where('shop_id', $shopStock->shop_id)->where('role', 'shop_admin')->get();
        $itemName = $shopStock->item?->item_name ?? 'Product';
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title'   => 'Stock Deletion Request Rejected',
                'message' => "The owner rejected your request to delete stock batch #{$shopStock->id} (\"{$itemName}\").",
            ]);
        }

        return back()->with('success', 'Stock deletion request rejected.');
    }

    public function requestEdit(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isShopAdmin() || $shopStock->shop_id !== $user->shop_id) {
            abort(403, 'Unauthorized.');
        }

        $request->validate([
            'requested_quantity' => 'required|integer|min:0',
            'reason'             => 'required|string|max:255',
        ]);

        if ($shopStock->is_admin_stock) {
            $oldQty = intval($shopStock->remaining_quantity);
            $newQty = intval($request->requested_quantity);
            $oldInitialQty = intval($shopStock->quantity);
            $diff = $newQty - $oldQty;

            $shopStock->update([
                'remaining_quantity' => $newQty,
                'quantity'           => $oldInitialQty + $diff,
            ]);

            StockLog::create([
                'item_id'          => $shopStock->item_id,
                'from_location'    => $user->shop?->shop_name ?? 'Shop',
                'to_location'      => $user->shop?->shop_name ?? 'Shop',
                'quantity'         => abs($diff),
                'transaction_type' => 'ADJUSTMENT',
                'performed_by'     => $user->id,
                'date'             => now(),
                'notes'            => "Shop Admin adjusted admin stock batch #{$shopStock->id} quantity from {$oldQty} to {$newQty} (Reason: {$request->reason})",
                'is_admin_stock'   => true,
            ]);

            return back()->with('success', 'Admin stock quantity updated successfully.');
        }

        $shopStock->update([
            'pending_quantity_request' => $request->requested_quantity,
            'pending_quantity_reason'  => $request->reason,
        ]);

        $itemName = $shopStock->item?->item_name ?? 'Item';
        $shopName = $user->shop?->shop_name ?? 'Shop';

        $owners = User::whereIn('role', ['owner', 'system_admin'])->get();
        foreach ($owners as $owner) {
            Notification::create([
                'user_id' => $owner->id,
                'title'   => 'Stock Edit Request',
                'message' => "Admin {$user->name} ({$shopName}) requested to update remaining quantity for \"{$itemName}\" (Batch #{$shopStock->id}) from {$shopStock->remaining_quantity} to {$request->requested_quantity}. Reason: {$request->reason}",
            ]);
        }

        return back()->with('success', 'Your edit request has been sent to the owner.');
    }

    public function approveQuantity(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }

        if (is_null($shopStock->pending_quantity_request)) {
            return back()->with('error', 'No pending quantity request found.');
        }

        $oldQty = intval($shopStock->remaining_quantity);
        $newQty = intval($shopStock->pending_quantity_request);
        $oldInitialQty = intval($shopStock->quantity);
        $reason = $shopStock->pending_quantity_reason;

        $diff = $newQty - $oldQty;
        $newInitialQty = $oldInitialQty + $diff;

        $shopStock->update([
            'remaining_quantity'       => $newQty,
            'quantity'                 => $newInitialQty,
            'pending_quantity_request' => null,
            'pending_quantity_reason'  => null,
        ]);

        if ($oldQty !== $newQty) {
            StockLog::create([
                'item_id'          => $shopStock->item_id,
                'from_location'    => $shopStock->shop->shop_name,
                'to_location'      => $shopStock->shop->shop_name,
                'quantity'         => abs($newQty - $oldQty),
                'transaction_type' => 'ADJUSTMENT',
                'performed_by'     => Auth::id(),
                'date'             => now(),
                'notes'            => "Approved shop stock edit request: adjusted remaining qty from {$oldQty} to {$newQty} (Reason: {$reason})",
                'is_admin_stock'   => $shopStock->is_admin_stock,
            ]);
        }

        // Notify admins of this shop
        $admins = User::where('shop_id', $shopStock->shop_id)->where('role', 'shop_admin')->get();
        $itemName = $shopStock->item?->item_name ?? 'Item';
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title'   => 'Stock Edit Approved',
                'message' => "The owner has approved your request to adjust remaining quantity for \"{$itemName}\" (Batch #{$shopStock->id}) to {$newQty}.",
            ]);
        }

        return back()->with('success', 'Quantity edit request approved successfully.');
    }

    public function rejectQuantity(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }

        if (is_null($shopStock->pending_quantity_request)) {
            return back()->with('error', 'No pending quantity request found.');
        }

        $shopStock->update([
            'pending_quantity_request' => null,
            'pending_quantity_reason'  => null,
        ]);

        // Notify admins of this shop
        $admins = User::where('shop_id', $shopStock->shop_id)->where('role', 'shop_admin')->get();
        $itemName = $shopStock->item?->item_name ?? 'Item';
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'title'   => 'Stock Edit Rejected',
                'message' => "The owner has rejected your request to adjust remaining quantity for \"{$itemName}\" (Batch #{$shopStock->id}).",
            ]);
        }

        return back()->with('success', 'Quantity edit request rejected.');
    }

    public function quickRestock(Request $request)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !($user->isShopAdmin() && $user->shop_id == $request->shop_id)) {
            abort(403, 'Unauthorized.');
        }

        if ($user->isOwner()) {
            // ── OWNER: create a proper stock transfer from warehouse ──────────
            $request->validate([
                'shop_id'  => 'required|exists:shops,id',
                'item_id'  => 'required|exists:items,id',
                'quantity' => 'required|integer|min:1',
            ]);

            $itemId  = $request->item_id;
            $shopId  = $request->shop_id;
            $qty     = $request->quantity;
            $item    = \App\Models\Item::findOrFail($itemId);
            $shop    = \App\Models\Shop::findOrFail($shopId);

            // Check warehouse availability
            $available = \App\Models\MainStock::where('item_id', $itemId)
                ->where('remaining_quantity', '>', 0)
                ->sum('remaining_quantity');

            if ($available < $qty) {
                return back()->withInput()->withErrors([
                    'quantity' => "Insufficient warehouse stock for \"{$item->item_name}\". Available: {$available}, Requested: {$qty}.",
                ]);
            }

            // Get pricing from latest available batch
            $mainStock = \App\Models\MainStock::where('item_id', $itemId)
                ->where('remaining_quantity', '>', 0)
                ->orderByDesc('date_received')
                ->first();

            DB::transaction(function () use ($request, $shop, $shopId, $itemId, $qty, $item, $mainStock) {
                // Create transfer record
                $transfer = \App\Models\StockTransfer::create([
                    'from_store'    => 'Main Warehouse',
                    'to_shop'       => $shopId,
                    'approved_by'   => Auth::id(),
                    'request_id'    => null,
                    'transfer_date' => now()->toDateString(),
                    'status'        => 'pending_receipt',
                ]);

                // Deduct from warehouse (FIFO)
                $remaining = $qty;
                $batches   = \App\Models\MainStock::where('item_id', $itemId)
                    ->where('remaining_quantity', '>', 0)
                    ->orderBy('date_received')
                    ->get();
                foreach ($batches as $batch) {
                    if ($remaining <= 0) break;
                    $deduct = min($batch->remaining_quantity, $remaining);
                    $batch->decrement('remaining_quantity', $deduct);
                    $remaining -= $deduct;
                }

                // Create transfer item
                \App\Models\StockTransferItem::create([
                    'transfer_id'   => $transfer->id,
                    'item_id'       => $itemId,
                    'quantity'      => $qty,
                    'buying_price'  => $mainStock?->buying_price ?? 0,
                    'selling_price' => $mainStock?->selling_price ?? 0,
                    'status'        => 'pending',
                ]);

                // Audit log
                StockLog::create([
                    'item_id'          => $itemId,
                    'from_location'    => 'Main Warehouse',
                    'to_location'      => $shop->shop_name,
                    'quantity'         => $qty,
                    'transaction_type' => 'STOCK_TRANSFER',
                    'performed_by'     => Auth::id(),
                    'date'             => now()->toDateString(),
                    'notes'            => "Quick restock: dispatched {$qty} units of \"{$item->item_name}\" to {$shop->shop_name} (Transfer #{$transfer->id})",
                ]);

                // Notify shop admins
                $shopAdmins = User::where('shop_id', $shopId)->where('role', 'shop_admin')->get();
                foreach ($shopAdmins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'title'   => 'Quick Restock Dispatched',
                        'message' => "Owner dispatched {$qty} unit(s) of \"{$item->item_name}\" to your shop via quick restock (Transfer #{$transfer->id}). Please confirm receipt.",
                    ]);
                }
            });

            return redirect()->route('stock-transfers.index')
                ->with('success', "Quick restock dispatched: {$qty} unit(s) of \"{$item->item_name}\" sent to {$shop->shop_name}. Awaiting shop admin receipt confirmation.");
        }

        // ── SHOP ADMIN: direct admin stock restock ───────────────────────
        $request->validate([
            'shop_id'            => 'required|exists:shops,id',
            'item_id'            => 'required|exists:items,id',
            'buying_price'       => 'required|numeric|min:0',
            'selling_price'      => 'required|numeric|min:0',
            'quantity'           => 'required|integer|min:1',
            'date_received'      => 'required|date',
            'low_stock_alert'    => 'required|integer|min:0',
        ]);

        $shopStock = ShopStock::create([
            'shop_id'            => $request->shop_id,
            'item_id'            => $request->item_id,
            'buying_price'       => $request->buying_price,
            'selling_price'      => $request->selling_price,
            'quantity'           => $request->quantity,
            'remaining_quantity' => $request->quantity,
            'date_received'      => $request->date_received,
            'low_stock_alert'    => $request->low_stock_alert,
            'is_admin_stock'     => true,
            'is_sellable'        => true,
        ]);

        StockLog::create([
            'item_id'          => $shopStock->item_id,
            'from_location'    => 'Admin Restock',
            'to_location'      => $shopStock->shop->shop_name,
            'quantity'         => $shopStock->quantity,
            'transaction_type' => 'STOCK_RECEIVED',
            'performed_by'     => Auth::id(),
            'date'             => $shopStock->date_received,
            'notes'            => "Quick restocked {$shopStock->quantity} units for product \"{$shopStock->item->item_name}\" (Admin Stock)",
            'is_admin_stock'   => true,
        ]);

        return redirect()->route('shop-stock.index', ['shop_id' => $shopStock->shop_id])
            ->with('success', 'Admin stock quick restocked successfully.');
    }

    /**
     * Return available warehouse quantity for a given item (AJAX).
     */
    public function warehouseAvailable(Request $request)
    {
        $user = Auth::user();
        if (!$user->isOwner()) {
            abort(403, 'Unauthorized.');
        }

        $itemId    = $request->input('item_id');
        $available = \App\Models\MainStock::where('item_id', $itemId)
            ->where('remaining_quantity', '>', 0)
            ->sum('remaining_quantity');

        return response()->json(['available' => (int) $available]);
    }

    public function finishedIndex(Request $request)
    {
        $user = Auth::user();
        $shopId = $user->isOwner() ? $request->get('shop_id', null) : $user->shop_id;

        $finishedQuery = ShopStock::query();
        if ($shopId) {
            $finishedQuery->where('shop_stocks.shop_id', $shopId);
        }
        if ($user->isOwner()) {
            $finishedQuery->where('shop_stocks.is_admin_stock', false);
        }

        $finishedCount = DB::table(DB::raw("({$finishedQuery->select('shop_stocks.shop_id', 'shop_stocks.item_id', DB::raw('SUM(shop_stocks.remaining_quantity) as total_rem'))->groupBy('shop_stocks.shop_id', 'shop_stocks.item_id')->havingRaw('SUM(shop_stocks.remaining_quantity) = 0')->toSql()}) as sub"))
            ->mergeBindings($finishedQuery->toBase())
            ->count();

        $shops = $user->isOwner() ? Shop::active()->get() : collect();
        $lowStockQuery = ShopStock::query();
        if (!$user->isOwner()) {
            $lowStockQuery->where('shop_stocks.shop_id', $user->shop_id);
        } else {
            if ($shopId) {
                $lowStockQuery->where('shop_stocks.shop_id', $shopId);
            }
            $lowStockQuery->where('shop_stocks.is_admin_stock', false);
        }

        $lowStockItems = DB::table(DB::raw("({$lowStockQuery->select('shop_stocks.shop_id', 'shop_stocks.item_id', DB::raw('SUM(shop_stocks.remaining_quantity) as total_rem'), DB::raw('MAX(shop_stocks.low_stock_alert) as alert_thresh'))->groupBy('shop_stocks.shop_id', 'shop_stocks.item_id')->havingRaw('SUM(shop_stocks.remaining_quantity) > 0 AND SUM(shop_stocks.remaining_quantity) <= MAX(shop_stocks.low_stock_alert)')->toSql()}) as sub"))
            ->mergeBindings($lowStockQuery->toBase())
            ->count();

        $items = collect();
        $categories = collect();
        if ($user->isOwner()) {
            $categories = \App\Models\Category::where('is_admin_category', false)->orderBy('category_name')->get();
            $items = \App\Models\Item::where('is_admin_item', false)->orderBy('item_name')->get();
        } elseif ($user->isShopAdmin() || $user->isSeller()) {
            $items = \App\Models\Item::with(['shopStocks' => function ($q) use ($user) {
                $q->where('shop_id', $user->shop_id);
            }, 'mainStocks'])->where(function ($q) use ($user) {
                $q->where('is_admin_item', false)
                  ->orWhere(function ($sq) use ($user) {
                      $sq->where('is_admin_item', true)
                         ->where('shop_id', $user->shop_id);
                  });
            })->orderBy('item_name')->get();

            $categories = \App\Models\Category::where(function ($q) use ($user) {
                $q->where('is_admin_category', false)
                  ->orWhere(function ($sq) use ($user) {
                      $sq->where('is_admin_category', true)
                         ->where('shop_id', $user->shop_id);
                  });
            })->orderBy('category_name')->get();
        }

        return view('shop-stock.finished', compact('shops', 'shopId', 'finishedCount', 'lowStockItems', 'categories', 'items'));
    }

    public function finishedData(Request $request)
    {
        $user = Auth::user();
        $shopId = $user->isOwner() ? $request->get('shop_id', null) : $user->shop_id;

        $query = ShopStock::query();

        if ($shopId) {
            $query->where('shop_stocks.shop_id', $shopId);
        }

        if ($user->isOwner()) {
            $query->where('shop_stocks.is_admin_stock', false);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('item', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        $itemId = $request->input('item_id', $request->input('product_id'));
        if (!empty($itemId)) {
            $query->where('shop_stocks.item_id', $itemId);
        }

        // Only include items where overall remaining quantity in the shop is 0
        $query->whereNotIn('shop_stocks.item_id', function ($sub) use ($shopId) {
            $sub->select('item_id')
                ->from('shop_stocks')
                ->where('remaining_quantity', '>', 0)
                ->when($shopId, fn($q) => $q->where('shop_id', $shopId));
        });

        $searchValue = trim($request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $q->orWhereHas('item', function ($sq) use ($searchValue) {
                    $sq->where('item_name', 'like', "%{$searchValue}%")
                       ->orWhere('brand', 'like', "%{$searchValue}%")
                       ->orWhere('model', 'like', "%{$searchValue}%")
                       ->orWhereHas('category', function ($cq) use ($searchValue) {
                           $cq->where('category_name', 'like', "%{$searchValue}%");
                       });
                })->orWhereHas('shop', function ($sq) use ($searchValue) {
                    $sq->where('shop_name', 'like', "%{$searchValue}%");
                });
            });
        }

        $groupedQuery = (clone $query)
            ->select(
                'shop_stocks.shop_id',
                'shop_stocks.item_id',
                'shop_stocks.buying_price',
                'shop_stocks.selling_price',
                'shop_stocks.is_admin_stock',
                'shop_stocks.low_stock_alert',
                DB::raw('SUM(shop_stocks.quantity) as total_quantity'),
                DB::raw('SUM(shop_stocks.remaining_quantity) as total_remaining_quantity'),
                DB::raw('MIN(shop_stocks.id) as first_id'),
                DB::raw('GROUP_CONCAT(shop_stocks.id) as all_ids_str')
            )
            ->groupBy(
                'shop_stocks.shop_id',
                'shop_stocks.item_id',
                'shop_stocks.buying_price',
                'shop_stocks.selling_price',
                'shop_stocks.is_admin_stock',
                'shop_stocks.low_stock_alert'
            )
            ->havingRaw('SUM(shop_stocks.remaining_quantity) = 0');

        $recordsTotal = DB::table(DB::raw("({$groupedQuery->toBase()->toSql()}) as sub"))
            ->mergeBindings($groupedQuery->toBase())
            ->count();
        $recordsFiltered = $recordsTotal;

        $orderColumnIndex = $request->input('order.0.column', 3);
        $orderDirection = strtolower($request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        switch ((int) $orderColumnIndex) {
            case 2:
                $groupedQuery->leftJoin('shops', 'shops.id', '=', 'shop_stocks.shop_id')
                      ->orderBy('shops.shop_name', $orderDirection);
                break;
            case 3:
                $groupedQuery->leftJoin('items', 'items.id', '=', 'shop_stocks.item_id')
                      ->orderBy('items.item_name', $orderDirection);
                break;
            case 5:
                $groupedQuery->orderBy(DB::raw('SUM(shop_stocks.quantity)'), $orderDirection);
                break;
            default:
                $groupedQuery->leftJoin('items', 'items.id', '=', 'shop_stocks.item_id')
                      ->orderBy('items.item_name', $orderDirection);
                break;
        }

        $start = max(0, (int) $request->input('start', 0));
        $allowedLengths = [10, 25, 50, 100];
        $requestedLength = (int) $request->input('length', 10);
        $length = in_array($requestedLength, $allowedLengths, true) ? $requestedLength : 10;

        $pageGroupedStocks = $groupedQuery->skip($start)->take($length)->get();

        $data = [];
        $iterator = $start + 1;

        foreach ($pageGroupedStocks as $groupRow) {
            $allIds = array_map('intval', explode(',', $groupRow->all_ids_str));
            $firstSt = ShopStock::with('item.category', 'shop')->find($groupRow->first_id);
            if (!$firstSt) continue;

            $totalQty = (int) $groupRow->total_quantity;
            $shopName = e($firstSt->shop->shop_name ?? 'N/A');

            $imageHtml = $firstSt->item?->image_path
                ? '<div class="product-img-wrapper overflow-hidden rounded position-relative" style="width: 36px; height: 36px; flex-shrink: 0; cursor: pointer; border: 1px solid var(--card-border);" onclick="zoomProductImage(\'' . asset('media/' . $firstSt->item->image_path) . '\', \'' . addslashes(e($firstSt->item->item_name ?? '')) . '\')" title="Click to zoom image">
                    <img src="' . asset('media/' . $firstSt->item->image_path) . '" alt="' . e($firstSt->item->item_name ?? '') . '" class="product-img-thumb w-100 h-100" style="object-fit: cover; transition: transform 0.25s ease;">
                    <div class="img-zoom-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0, 0, 0, 0.45); opacity: 0; transition: opacity 0.2s ease;">
                        <i class="bi bi-zoom-in text-white fs-6"></i>
                    </div>
                </div>'
                : '<div class="rounded d-flex align-items-center justify-content-center bg-light text-muted" style="width:36px;height:36px;border:1px solid var(--card-border);flex-shrink:0;"><i class="bi bi-image" style="font-size:0.8rem;"></i></div>';

            $productHtml = '<div class="d-flex align-items-center gap-2">' . $imageHtml . '<div>';
            $productHtml .= '<div style="font-weight:600;font-size:.83rem;">' . e($firstSt->item->item_name ?? 'N/A') . '</div>';
            $productHtml .= '<div style="font-size:.7rem;color:var(--text-secondary);">' . e($firstSt->item->brand ?? '');
            if ($firstSt->is_admin_stock) {
                $productHtml .= ' <span style="background:rgba(57,178,255,.12);color:#39b2ff;padding:.15rem .4rem;border-radius:6px;font-size:.65rem;font-weight:600;margin-left:5px;">Admin Stock</span>';
            }
            $productHtml .= '</div></div></div>';

            $categoryHtml = '<span style="background:rgba(188,140,255,.12);color:#bc8cff;padding:.2rem .5rem;border-radius:6px;font-size:.73rem;">' . e($firstSt->item?->category?->category_name ?? 'General') . '</span>';

            $remainingHtml = '<span class="badge bg-danger text-white px-2 py-1" style="font-size:0.75rem;"><i class="bi bi-x-circle-fill me-1"></i> Finished (0)</span>';

            // Calculate sales velocity & average sales
            $totalSold = (int) \App\Models\SaleItem::whereHas('sale', function ($q) use ($firstSt) {
                $q->where('status', 'completed')->where('shop_id', $firstSt->shop_id);
            })->where('item_id', $firstSt->item_id)->sum('quantity');

            $firstSale = \App\Models\Sale::where('status', 'completed')
                ->where('shop_id', $firstSt->shop_id)
                ->whereHas('items', fn($q) => $q->where('item_id', $firstSt->item_id))
                ->min('sale_date');

            if ($firstSale && $totalSold > 0) {
                $months = max(1, \Carbon\Carbon::parse($firstSale)->diffInMonths(now()) + 1);
                $avgMonthly = round($totalSold / $months, 1);
                $avgSalesHtml = '<div class="fw-bold text-primary" style="font-size:0.83rem;">' . number_format($totalSold) . ' units sold</div>'
                    . '<div class="text-muted" style="font-size:0.7rem;"><i class="bi bi-graph-up-arrow me-1 text-success"></i> ~' . $avgMonthly . ' units / month</div>';
            } else if ($totalSold > 0) {
                $avgSalesHtml = '<div class="fw-bold text-primary" style="font-size:0.83rem;">' . number_format($totalSold) . ' units sold</div>';
            } else {
                $avgSalesHtml = '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size:0.68rem;">No sales recorded</span>';
            }

            if (auth()->user()->isOwner()) {
                if ($firstSt->item && $firstSt->item->components()->exists()) {
                    $displayBp = $firstSt->item->getDynamicPriceForMainStore('buying_price');
                    $displaySp = $firstSt->item->getDynamicPriceForMainStore('selling_price');
                } else {
                    $msStock = \App\Models\MainStock::where('item_id', $firstSt->item_id)->orderByDesc('date_received')->first();
                    $displayBp = $msStock ? $msStock->buying_price : $firstSt->buying_price;
                    $displaySp = $msStock ? $msStock->selling_price : $firstSt->selling_price;
                }
            } else {
                $displayBp = $firstSt->buying_price;
                $displaySp = $firstSt->selling_price;
            }

            $buyingPriceHtml = 'TZS ' . number_format($displayBp, 0);
            $sellingPriceHtml = 'TZS ' . number_format($displaySp, 0);

            $actions = '<div class="d-flex align-items-center gap-2">';
            if (auth()->user()->isOwner() || (auth()->user()->isShopAdmin() && auth()->user()->shop_id == $firstSt->shop_id)) {
                if ($firstSt->is_admin_stock) {
                    $actions .= '<button type="button" class="btn btn-xs btn-success fw-bold btn-quick-restock" data-shop-id="' . $firstSt->shop_id . '" data-item-id="' . $firstSt->item_id . '" data-item-name="' . e($firstSt->item->item_name ?? '') . '" data-buying-price="' . (int)$displayBp . '" data-selling-price="' . (int)$displaySp . '" data-low-stock-alert="' . $firstSt->low_stock_alert . '" data-is-admin-stock="1" title="Quick Restock Admin Stock"><i class="bi bi-plus-circle me-1"></i> Quick Restock</button>';
                } else {
                    if (auth()->user()->isShopAdmin()) {
                        $actions .= '<a href="' . route('stock-requests.create', ['item_id' => $firstSt->item_id]) . '" class="btn btn-xs btn-primary fw-bold" title="Request Stock from Main Warehouse"><i class="bi bi-cart-plus me-1"></i> Request Stock</a>';
                    } else {
                        $actions .= '<button type="button" class="btn btn-xs btn-success fw-bold btn-quick-restock" data-shop-id="' . $firstSt->shop_id . '" data-item-id="' . $firstSt->item_id . '" data-item-name="' . e($firstSt->item->item_name ?? '') . '" data-buying-price="' . (int)$displayBp . '" data-selling-price="' . (int)$displaySp . '" data-low-stock-alert="' . $firstSt->low_stock_alert . '" data-is-admin-stock="0" title="Quick Restock Out of Stock Item"><i class="bi bi-plus-circle me-1"></i> Quick Restock</button>';
                    }
                }
            }
            $actions .= '<a href="' . route('shop-stock.show', $firstSt) . '" class="btn btn-xs btn-outline-custom" title="View details"><i class="bi bi-eye"></i></a>';
            $actions .= '</div>';

            $row = [
                'iteration' => $iterator++,
                'shop' => $shopName,
                'product' => $productHtml,
                'category' => $categoryHtml,
                'initial_qty' => $totalQty,
                'remaining_qty' => $remainingHtml,
                'average_sales' => $avgSalesHtml,
                'selling_price' => $sellingPriceHtml,
                'actions' => $actions,
            ];

            if (auth()->user()->isOwner() || auth()->user()->isShopAdmin()) {
                $row['buying_price'] = $buyingPriceHtml;
            }

            $data[] = $row;
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * Transfer an Admin Stock batch to Owner Stock.
     * If no sales have occurred (remaining == quantity), converts the batch in-place.
     * If partial sales occurred (0 < remaining < quantity), retains the sold units as
     * a finished admin stock batch (quantity = sold, remaining = 0) and creates a new
     * Owner Stock batch for the remaining units.
     */
    public function transferToOwnerStock(Request $request, ShopStock $shopStock)
    {
        $user = Auth::user();
        if (!$user->isOwner() && !($user->isShopAdmin() && $user->shop_id == $shopStock->shop_id)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
            }
            abort(403, 'Unauthorized.');
        }

        if (!$shopStock->is_admin_stock) {
            $msg = 'This stock batch is already Owner Stock.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $remainingQty = (int) $shopStock->remaining_quantity;
        if ($remainingQty <= 0) {
            $msg = 'Cannot transfer: This stock batch has no remaining quantity (it is already completely sold out).';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $initialQty = (int) $shopStock->quantity;
        $soldQty = max(0, $initialQty - $remainingQty);

        $buyingPrice = $request->filled('buying_price') ? floatval($request->buying_price) : floatval($shopStock->buying_price);
        $sellingPrice = $request->filled('selling_price') ? floatval($request->selling_price) : floatval($shopStock->selling_price);

        if ($buyingPrice < 0 || $sellingPrice < 0) {
            $msg = 'Prices cannot be negative.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        if ($sellingPrice < $buyingPrice) {
            $msg = 'Selling price must be greater than or equal to buying price.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $dateReceived = $shopStock->date_received ? $shopStock->date_received->format('Y-m-d') : now()->toDateString();
        $shop = $shopStock->shop;
        $shopName = $shop?->shop_name ?? 'Shop';
        $item = $shopStock->item;
        $itemName = $item?->item_name ?? 'Product';

        DB::transaction(function () use (
            $shopStock,
            $user,
            $item,
            $itemName,
            $shopName,
            $initialQty,
            $remainingQty,
            $soldQty,
            $buyingPrice,
            $sellingPrice,
            $dateReceived
        ) {
            // 1. If product was marked as admin item, convert it to master owner catalog
            if ($item && $item->is_admin_item) {
                $item->update([
                    'is_admin_item' => false,
                    'shop_id'       => null,
                ]);

                if ($item->category && $item->category->is_admin_category) {
                    $item->category->update([
                        'is_admin_category' => false,
                        'shop_id'           => null,
                    ]);
                }
            }

            $stockService = app(\App\Services\MainStoreStockService::class);

            if ($soldQty === 0) {
                // ── SCENARIO A: Full untouched batch transfer ────────────────────────
                $shopStock->update([
                    'is_admin_stock' => false,
                    'buying_price'   => $buyingPrice,
                    'selling_price'  => $sellingPrice,
                ]);

                // Register reference in MainStore
                $stockService->processStockAddition(
                    (int) $shopStock->item_id,
                    (int) $remainingQty,
                    (float) (0.5 * $buyingPrice),
                    (float) $buyingPrice,
                    $dateReceived,
                    $user->id,
                    "Admin stock batch #{$shopStock->id} transferred to Owner stock (Full batch)",
                    true
                );

                // Stock transfer record
                $transfer = \App\Models\StockTransfer::create([
                    'from_store'    => 'Main Warehouse',
                    'to_shop'       => $shopStock->shop_id,
                    'approved_by'   => $user->id,
                    'transfer_date' => $dateReceived,
                    'status'        => 'received',
                ]);

                \App\Models\StockTransferItem::create([
                    'transfer_id'   => $transfer->id,
                    'item_id'       => $shopStock->item_id,
                    'quantity'      => $remainingQty,
                    'buying_price'  => 0.5 * $buyingPrice,
                    'selling_price' => $buyingPrice,
                    'status'        => 'received',
                    'received_by'   => $user->id,
                    'received_at'   => now(),
                ]);

                // Stock Log
                \App\Models\StockLog::create([
                    'item_id'          => $shopStock->item_id,
                    'from_location'    => 'Supplier (Admin)',
                    'to_location'      => $shopName,
                    'quantity'         => $remainingQty,
                    'transaction_type' => 'STOCK_RECEIVED',
                    'performed_by'     => $user->id,
                    'date'             => now(),
                    'notes'            => "Admin stock batch #{$shopStock->id} (\"{$itemName}\") transferred to Owner stock by {$user->name}",
                    'is_admin_stock'   => false,
                ]);

            } else {
                // ── SCENARIO B: Partially sold batch ─────────────────────────────────
                // 1. Retain sold quantity in original batch and finalize it as finished admin stock
                $shopStock->update([
                    'quantity'           => $soldQty,
                    'remaining_quantity' => 0,
                ]);

                // 2. Create new Owner Stock batch with the remaining units
                $newOwnerStock = ShopStock::create([
                    'shop_id'            => $shopStock->shop_id,
                    'item_id'            => $shopStock->item_id,
                    'buying_price'       => $buyingPrice,
                    'selling_price'      => $sellingPrice,
                    'quantity'           => $remainingQty,
                    'remaining_quantity' => $remainingQty,
                    'low_stock_alert'    => $shopStock->low_stock_alert ?? 1,
                    'date_received'      => $dateReceived,
                    'is_price_pending'   => false,
                    'is_sellable'        => true,
                    'is_admin_stock'     => false,
                ]);

                // Register reference in MainStore for remaining units
                $stockService->processStockAddition(
                    (int) $shopStock->item_id,
                    (int) $remainingQty,
                    (float) (0.5 * $buyingPrice),
                    (float) $buyingPrice,
                    $dateReceived,
                    $user->id,
                    "Owner stock batch #{$newOwnerStock->id} created from transferred Admin Stock batch #{$shopStock->id}",
                    true
                );

                // Stock transfer record
                $transfer = \App\Models\StockTransfer::create([
                    'from_store'    => 'Main Warehouse',
                    'to_shop'       => $shopStock->shop_id,
                    'approved_by'   => $user->id,
                    'transfer_date' => $dateReceived,
                    'status'        => 'received',
                ]);

                \App\Models\StockTransferItem::create([
                    'transfer_id'   => $transfer->id,
                    'item_id'       => $shopStock->item_id,
                    'quantity'      => $remainingQty,
                    'buying_price'  => 0.5 * $buyingPrice,
                    'selling_price' => $buyingPrice,
                    'status'        => 'received',
                    'received_by'   => $user->id,
                    'received_at'   => now(),
                ]);

                // Log adjustment on original admin batch
                \App\Models\StockLog::create([
                    'item_id'          => $shopStock->item_id,
                    'from_location'    => $shopName,
                    'to_location'      => $shopName,
                    'quantity'         => $remainingQty,
                    'transaction_type' => 'ADJUSTMENT',
                    'performed_by'     => $user->id,
                    'date'             => now(),
                    'notes'            => "Admin stock batch #{$shopStock->id} (\"{$itemName}\") split: {$remainingQty} unit(s) transferred to Owner Stock (Batch #{$newOwnerStock->id}). {$soldQty} sold unit(s) retained as finished admin stock.",
                    'is_admin_stock'   => true,
                ]);

                // Log receipt on new owner batch
                \App\Models\StockLog::create([
                    'item_id'          => $shopStock->item_id,
                    'from_location'    => 'Admin Stock #' . $shopStock->id,
                    'to_location'      => $shopName,
                    'quantity'         => $remainingQty,
                    'transaction_type' => 'STOCK_RECEIVED',
                    'performed_by'     => $user->id,
                    'date'             => now(),
                    'notes'            => "Owner stock batch #{$newOwnerStock->id} created from transferred Admin Stock batch #{$shopStock->id} by {$user->name}",
                    'is_admin_stock'   => false,
                ]);
            }

            // Notify sellers in this shop
            $sellers = \App\Models\User::where('shop_id', $shopStock->shop_id)->where('role', 'seller')->get();
            foreach ($sellers as $seller) {
                \App\Models\Notification::create([
                    'user_id' => $seller->id,
                    'title'   => 'Stock Transferred to Owner Stock',
                    'message' => "Admin has transferred {$remainingQty} unit(s) of \"{$itemName}\" to Owner Stock.",
                ]);
            }
        });

        $successMsg = ($soldQty === 0)
            ? "Batch #{$shopStock->id} ({$remainingQty} units of {$itemName}) transferred to Owner Stock successfully."
            : "Transferred {$remainingQty} unit(s) of {$itemName} to a new Owner Stock batch. {$soldQty} sold unit(s) retained as finished Admin Stock.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Return shop stock items whose Main Store buying/selling price changed and require Shop Admin action.
     */
    public function priceReminders(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->isShopAdmin() || !$user->shop_id) {
            return response()->json([
                'due_items'     => [],
                'total_pending' => 0,
                'pricing_mode'  => Setting::get('store_pricing_mode', 'INDEPENDENT'),
                'shop_name'     => '',
                'ringtone_url'  => null,
                'index_url'     => route('shop-stock.index'),
                'server_now_ts' => now()->timestamp,
            ]);
        }

        $now = now();
        $pricingMode = Setting::get('store_pricing_mode', 'INDEPENDENT');
        $isIndependent = $pricingMode === 'INDEPENDENT';

        $pendingQuery = ShopStock::with(['item.category', 'item.unit', 'shop'])
            ->where('shop_id', $user->shop_id)
            ->where('is_price_pending', true)
            ->where('is_admin_stock', false)
            ->orderByDesc('updated_at');

        // In DEPENDENT mode, only alert Shop Admin for Main Store price pushes (where pending price matches new buying price),
        // not for price edit requests that the Shop Admin submitted for Owner approval.
        if (!$isIndependent) {
            $pendingQuery->whereNotNull('pending_selling_price')
                ->whereColumn('pending_selling_price', 'buying_price');
        }

        $pendingStocks = $pendingQuery->get();
        $grouped = $pendingStocks->groupBy('item_id');

        $dueItems = [];
        foreach ($grouped as $itemId => $batches) {
            $latestBatch = $batches->sortByDesc('updated_at')->first();
            $updatedAt = $latestBatch->updated_at ?? $now;
            $updatedAtTs = $updatedAt->timestamp;

            // Versioned snooze key: automatically re-alerts immediately if Main Store changes price again
            $cacheKey = "shop_price_reminder_snooze_{$user->id}_{$itemId}_{$updatedAtTs}";
            $snoozedUntil = Cache::get($cacheKey);
            if ($snoozedUntil && (int) $snoozedUntil > $now->timestamp) {
                continue;
            }

            $item = $latestBatch->item;
            $metaParts = array_filter([
                $item?->brand,
                $item?->model,
                $item?->category?->category_name,
            ]);

            $buyingPrice = (float) $latestBatch->buying_price;
            $sellingPrice = (float) $latestBatch->selling_price;
            $pendingSellingPrice = $latestBatch->pending_selling_price !== null
                ? (float) $latestBatch->pending_selling_price
                : null;
            $isSellable = $batches->every(fn ($b) => (bool) $b->is_sellable);
            $elapsedSeconds = max(0, (int) $updatedAt->diffInSeconds($now));

            $dueItems[] = [
                'shop_stock_id'         => (int) $latestBatch->id,
                'item_id'               => (int) $itemId,
                'name'                  => $item?->item_name ?? 'Product',
                'meta'                  => implode(' · ', $metaParts),
                'image_url'             => $item && $item->image_path ? asset('media/' . $item->image_path) : null,
                'unit'                  => $item?->unit?->symbol ?? 'pcs',
                'remaining_qty'         => (int) $batches->sum('remaining_quantity'),
                'batches_count'         => $batches->count(),
                'buying_price'          => $buyingPrice,
                'selling_price'         => $sellingPrice,
                'pending_selling_price' => $pendingSellingPrice,
                'suggested_price'       => max($sellingPrice, $buyingPrice),
                'is_sellable'           => $isSellable,
                'is_below_cost'         => $sellingPrice < $buyingPrice,
                'action_url'            => $isIndependent
                    ? route('shop-stock.update-price', $latestBatch)
                    : route('shop-stock.approve-price', $latestBatch),
                'action_method'         => $isIndependent ? 'PATCH' : 'POST',
                'updated_at_ts'         => $updatedAtTs,
                'updated_at_display'    => $updatedAt->format('M d, Y · h:i A'),
                'elapsed_seconds'       => $elapsedSeconds,
                'elapsed_human'         => $this->formatPriceElapsedDuration($elapsedSeconds),
            ];
        }

        $customRingtone = Setting::get('notification_sound_user_' . $user->id);
        $ringtoneUrl = null;
        if ($customRingtone && Storage::disk('public')->exists($customRingtone)) {
            $ringtoneUrl = asset('media/' . $customRingtone);
        }

        return response()->json([
            'due_items'     => $dueItems,
            'total_pending' => $grouped->count(),
            'pricing_mode'  => $pricingMode,
            'shop_name'     => $user->shop?->shop_name ?? 'Your Branch',
            'ringtone_url'  => $ringtoneUrl,
            'index_url'     => route('shop-stock.index'),
            'server_now_ts' => $now->timestamp,
        ]);
    }

    /**
     * Snooze pending price-change popup reminders for 1 hour for the current Shop Admin.
     */
    public function dismissPriceReminders(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->isShopAdmin() || !$user->shop_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'items'                 => 'required|array|min:1',
            'items.*.item_id'       => 'required|integer',
            'items.*.updated_at_ts' => 'required|integer',
        ]);

        $snoozeUntil = now()->addHour();
        $validItemIds = ShopStock::where('shop_id', $user->shop_id)
            ->where('is_price_pending', true)
            ->whereIn('item_id', collect($validated['items'])->pluck('item_id')->all())
            ->pluck('item_id')
            ->unique()
            ->all();

        foreach ($validated['items'] as $entry) {
            $itemId = (int) $entry['item_id'];
            if (!in_array($itemId, $validItemIds, true)) {
                continue;
            }
            $updatedAtTs = (int) $entry['updated_at_ts'];
            $cacheKey = "shop_price_reminder_snooze_{$user->id}_{$itemId}_{$updatedAtTs}";
            Cache::put($cacheKey, $snoozeUntil->timestamp, $snoozeUntil);
        }

        return response()->json([
            'success'        => true,
            'snoozed_until'  => $snoozeUntil->timestamp,
            'snooze_minutes' => 60,
        ]);
    }

    /**
     * Helper: format elapsed seconds into a clear human-readable duration.
     */
    private function formatPriceElapsedDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return 'Just now';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . ' ' . ($days === 1 ? 'day' : 'days');
        }
        if ($hours > 0) {
            $parts[] = $hours . ' ' . ($hours === 1 ? 'hr' : 'hrs');
        }
        if ($days === 0 && $minutes > 0) {
            $parts[] = $minutes . ' ' . ($minutes === 1 ? 'min' : 'mins');
        }

        return implode(', ', $parts) ?: 'Less than a minute';
    }
}

