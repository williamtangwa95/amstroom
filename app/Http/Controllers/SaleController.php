<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ShopStock;
use App\Models\MainStock;
use App\Models\StockLog;
use App\Models\Item;
use App\Models\User;
use App\Models\Notification;
use App\Services\StockAllocationService;
use App\Exceptions\InsufficientStockException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isOwner = $user->isOwner();
        $isIndependent = \App\Models\Setting::get('store_pricing_mode', 'INDEPENDENT') === 'INDEPENDENT';

        $shops = $isOwner ? \App\Models\Shop::active()->get() : collect();
        $shopId = $request->get('shop_id', '');

        // Default to current month if no date filter provided
        $dateFrom = $request->filled('date_from') ? $request->date_from : now()->startOfMonth()->toDateString();
        $dateTo   = $request->filled('date_to')   ? $request->date_to   : now()->endOfMonth()->toDateString();

        $revenueQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereNull('sales.deleted_at');

        if ($isOwner) {
            $revenueQuery->where('sales.is_admin_stock', false);
            if ($request->filled('shop_id')) {
                if ($request->shop_id === 'main_store') {
                    $revenueQuery->whereNull('sales.shop_id');
                } else {
                    $revenueQuery->where('sales.shop_id', $request->shop_id);
                }
            }
        } else {
            $revenueQuery->where('sales.shop_id', $user->shop_id);
        }

        $revenueQuery->whereDate('sales.sale_date', '>=', $dateFrom);
        $revenueQuery->whereDate('sales.sale_date', '<=', $dateTo);

        if ($request->filled('status')) {
            $revenueQuery->where('sales.status', $request->status);
        }

        $totalRevenue = (float) ((clone $revenueQuery)->selectRaw("
            SUM(
                CASE
                    WHEN ? = 1 AND sale_items.is_admin_stock = 1 THEN 0
                    WHEN ? = 1 AND ? = 1 AND sales.shop_id IS NOT NULL THEN COALESCE(sale_items.owner_realized_sp, sale_items.selling_price) * sale_items.quantity
                    ELSE COALESCE(sale_items.shop_realized_sp, sale_items.selling_price) * sale_items.quantity
                END
            ) as total_rev
        ", [$isOwner ? 1 : 0, $isOwner ? 1 : 0, $isIndependent ? 1 : 0])->value('total_rev') ?? 0);

        $paymentSummary = $this->computePaymentSummary(clone $revenueQuery, $isOwner, $isIndependent);

        $statusFilter = $request->input('status', '');

        return view('sales.index', compact('totalRevenue', 'paymentSummary', 'statusFilter', 'shops', 'shopId', 'dateFrom', 'dateTo'));
    }

    private function computePaymentSummary($revenueQuery, bool $isOwner, bool $isIndependent): array
    {
        $paymentBreakdownRaw = (clone $revenueQuery)
            ->selectRaw("
                sales.payment_method,
                SUM(
                    CASE
                        WHEN ? = 1 AND sale_items.is_admin_stock = 1 THEN 0
                        WHEN ? = 1 AND ? = 1 AND sales.shop_id IS NOT NULL THEN COALESCE(sale_items.owner_realized_sp, sale_items.selling_price) * sale_items.quantity
                        ELSE COALESCE(sale_items.shop_realized_sp, sale_items.selling_price) * sale_items.quantity
                    END
                ) as rev_sum
            ", [$isOwner ? 1 : 0, $isOwner ? 1 : 0, $isIndependent ? 1 : 0])
            ->groupBy('sales.payment_method')
            ->get();

        $paymentSummary = [
            'cash' => 0.0,
            'card' => 0.0,
            'mobile_money' => 0.0,
            'bank_transfer' => 0.0,
        ];

        foreach ($paymentBreakdownRaw as $row) {
            $val = (float) ($row->rev_sum ?? 0);
            if ($val <= 0) continue;

            $rawPm = trim($row->payment_method ?? '');
            $pm = strtolower(str_replace(['-', ' '], '_', $rawPm));

            if (in_array($pm, ['cash', 'physical_cash', 'money_cash', ''])) {
                $paymentSummary['cash'] += $val;
            } elseif (in_array($pm, ['card', 'pos', 'credit_card', 'debit_card', 'card_payment'])) {
                $paymentSummary['card'] += $val;
            } elseif (in_array($pm, ['mobile_money', 'mobile', 'mobilemoney', 'mpesa', 'm_pesa', 'tigopesa', 'tigo_pesa', 'airtel_money', 'halo_pesa'])) {
                $paymentSummary['mobile_money'] += $val;
            } elseif (in_array($pm, ['bank_transfer', 'bank', 'transfer', 'cheque', 'bank_deposit'])) {
                $paymentSummary['bank_transfer'] += $val;
            } else {
                $paymentSummary['cash'] += $val;
            }
        }

        return $paymentSummary;
    }

    public function data(Request $request)
    {
        $user = Auth::user();
        $isOwner = $user->isOwner();
        $isIndependent = \App\Models\Setting::get('store_pricing_mode', 'INDEPENDENT') === 'INDEPENDENT';

        $query = Sale::query();

        if ($isOwner) {
            $query->where('sales.is_admin_stock', false);
            if ($request->filled('shop_id')) {
                if ($request->shop_id === 'main_store') {
                    $query->whereNull('sales.shop_id');
                } else {
                    $query->where('sales.shop_id', $request->shop_id);
                }
            }
        } else {
            $query->where('sales.shop_id', $user->shop_id);
        }

        $recordsTotal = (clone $query)->count();

        // Default to current month if no date filter provided
        $dateFrom = $request->filled('date_from') ? $request->date_from : now()->startOfMonth()->toDateString();
        $dateTo   = $request->filled('date_to')   ? $request->date_to   : now()->endOfMonth()->toDateString();

        $query->whereDate('sales.sale_date', '>=', $dateFrom);
        $query->whereDate('sales.sale_date', '<=', $dateTo);
        if ($request->filled('status')) {
            $query->where('sales.status', $request->status);
        }

        $searchValue = trim($request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $cleanId = preg_replace('/[^0-9]/', '', $searchValue);
                if ($cleanId !== '') {
                    $q->orWhere('sales.id', $cleanId);
                }
                $q->orWhere('sales.customer_name', 'like', "%{$searchValue}%")
                  ->orWhere('sales.payment_method', 'like', "%{$searchValue}%")
                  ->orWhere('sales.status', 'like', "%{$searchValue}%")
                  ->orWhereHas('seller', function ($sq) use ($searchValue) {
                      $sq->where('name', 'like', "%{$searchValue}%");
                  })
                  ->orWhereHas('shop', function ($sq) use ($searchValue) {
                      $sq->where('shop_name', 'like', "%{$searchValue}%");
                  });
            });
        }

        $recordsFiltered = (clone $query)->count();

        $revenueQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereNull('sales.deleted_at');

        if ($isOwner) {
            $revenueQuery->where('sales.is_admin_stock', false);
            if ($request->filled('shop_id')) {
                if ($request->shop_id === 'main_store') {
                    $revenueQuery->whereNull('sales.shop_id');
                } else {
                    $revenueQuery->where('sales.shop_id', $request->shop_id);
                }
            }
        } else {
            $revenueQuery->where('sales.shop_id', $user->shop_id);
        }
        $revenueQuery->whereDate('sales.sale_date', '>=', $dateFrom);
        $revenueQuery->whereDate('sales.sale_date', '<=', $dateTo);
        if ($request->filled('status')) {
            $revenueQuery->where('sales.status', $request->status);
        }
        if ($searchValue !== '') {
            $revenueQuery->where(function ($q) use ($searchValue) {
                $cleanId = preg_replace('/[^0-9]/', '', $searchValue);
                if ($cleanId !== '') {
                    $q->orWhere('sales.id', $cleanId);
                }
                $q->orWhere('sales.customer_name', 'like', "%{$searchValue}%")
                  ->orWhere('sales.payment_method', 'like', "%{$searchValue}%")
                  ->orWhere('sales.status', 'like', "%{$searchValue}%")
                  ->orWhereExists(function ($sq) use ($searchValue) {
                      $sq->select(DB::raw(1))->from('users')->whereColumn('users.id', 'sales.seller_id')->where('name', 'like', "%{$searchValue}%");
                  })
                  ->orWhereExists(function ($sq) use ($searchValue) {
                      $sq->select(DB::raw(1))->from('shops')->whereColumn('shops.id', 'sales.shop_id')->where('shop_name', 'like', "%{$searchValue}%");
                  });
            });
        }

        $totalRevenue = (float) ((clone $revenueQuery)->selectRaw("
            SUM(
                CASE
                    WHEN ? = 1 AND sale_items.is_admin_stock = 1 THEN 0
                    WHEN ? = 1 AND ? = 1 AND sales.shop_id IS NOT NULL THEN COALESCE(sale_items.owner_realized_sp, sale_items.selling_price) * sale_items.quantity
                    ELSE COALESCE(sale_items.shop_realized_sp, sale_items.selling_price) * sale_items.quantity
                END
            ) as total_rev
        ", [$isOwner ? 1 : 0, $isOwner ? 1 : 0, $isIndependent ? 1 : 0])->value('total_rev') ?? 0);

        $paymentSummary = $this->computePaymentSummary(clone $revenueQuery, $isOwner, $isIndependent);

        $orderColumnIndex = $request->input('order.0.column', 9);
        $orderDirection = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        switch ((int) $orderColumnIndex) {
            case 1:
                $query->orderBy('sales.id', $orderDirection);
                break;
            case 2:
                $query->leftJoin('shops', 'shops.id', '=', 'sales.shop_id')
                      ->orderBy('shops.shop_name', $orderDirection)
                      ->select('sales.*');
                break;
            case 3:
                $query->leftJoin('users', 'users.id', '=', 'sales.seller_id')
                      ->orderBy('users.name', $orderDirection)
                      ->select('sales.*');
                break;
            case 4:
                $query->orderBy('sales.customer_name', $orderDirection);
                break;
            case 6:
                $query->orderBy('sales.payment_method', $orderDirection);
                break;
            case 7:
                $query->orderBy('sales.total_amount', $orderDirection);
                break;
            case 8:
                $query->orderBy('sales.status', $orderDirection);
                break;
            case 9:
            default:
                $query->orderBy('sales.sale_date', $orderDirection)->orderBy('sales.id', $orderDirection);
                break;
        }

        $start = max(0, (int) $request->input('start', 0));
        $allowedLengths = [10, 25, 50, 100];
        $requestedLength = (int) $request->input('length', 10);
        $length = in_array($requestedLength, $allowedLengths, true) ? $requestedLength : 10;

        $sales = $query->with('shop', 'seller', 'items', 'handoverReport')
            ->withCount('items')
            ->skip($start)
            ->take($length)
            ->get();

        // Batch-load active handover edit/return unlock requests for the current page (no N+1)
        \App\Models\HandoverEditRequest::ensureTableExists();
        $saleIds = $sales->pluck('id')->all();
        $activeRequestsBySale = empty($saleIds)
            ? collect()
            : \App\Models\HandoverEditRequest::with('requester')
                ->where('record_type', 'sale')
                ->whereIn('record_id', $saleIds)
                ->whereIn('status', ['pending', 'approved'])
                ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->get()
                ->groupBy('record_id')
                ->map(fn ($group) => $group->first());

        $data = [];
        foreach ($sales as $index => $sale) {
            $iteration = $start + $index + 1;
            $shopName = e($sale->shop?->shop_name ?? 'Main Store (Owner)');
            $sellerName = e($sale->seller?->name ?? 'Unknown');
            $customerName = e($sale->customer_name ?: 'Walk-in');
            $rawCustomerName = e($sale->customer_name ?? '');
            $itemsCountHtml = '<span style="background:rgba(88,166,255,.12);color:#58a6ff;padding:.2rem .5rem;border-radius:6px;font-size:.75rem;">' . $sale->items_count . ' item(s)</span>';
            $paymentMethod = e(str_replace('_', ' ', ucfirst($sale->payment_method)));
            $reportRevenue = 'TZS ' . number_format($sale->report_revenue, 0);

            $isLocked = $sale->isLockedByHandover();
            $handoverNo = $sale->handoverReport?->handover_no;
            $activeReq = $activeRequestsBySale->get($sale->id);
            $hasApprovedEdit = $activeReq && $activeReq->status === 'approved' && $activeReq->action_type === 'edit';
            $canEditCustomer = !$isLocked || $user->isOwner() || $hasApprovedEdit;

            $statusBadge = $sale->status === 'draft_proforma'
                ? '<span class="badge" style="background:#fef3c7;color:#92400e;font-size:.72rem;">Proforma</span>'
                : '<span class="badge" style="background:#d1fae5;color:#065f46;font-size:.72rem;">Completed</span>';

            if ($isLocked) {
                $statusBadge .= '<div class="mt-1"><span class="badge bg-dark-subtle text-dark border" style="font-size:.66rem;max-width:100%;white-space:normal;word-break:break-word;text-align:left;" title="Locked under submitted Cash Handover ' . e($handoverNo) . '"><i class="bi bi-lock-fill me-1"></i>' . e($handoverNo) . '</span></div>';
                if ($activeReq && $activeReq->status === 'pending') {
                    $statusBadge .= '<div class="mt-1"><span class="badge bg-warning text-dark" style="font-size:.65rem;max-width:100%;white-space:normal;word-break:break-word;text-align:left;" title="' . e($activeReq->reason) . '"><i class="bi bi-hourglass-split me-1"></i>' . e($activeReq->action_label) . ' Requested</span></div>';
                } elseif ($activeReq && $activeReq->status === 'approved') {
                    $statusBadge .= '<div class="mt-1"><span class="badge bg-info text-dark" style="font-size:.65rem;max-width:100%;white-space:normal;word-break:break-word;text-align:left;"><i class="bi bi-unlock-fill me-1"></i>Unlocked: ' . e($activeReq->action_label) . '</span></div>';
                }
            }

            $saleDate = $sale->sale_date->format('M d, Y');

            $showUrl = route('sales.show', $sale);
            $receiptUrl = route('sales.receipt', $sale);

            $actions = '<div class="d-flex gap-1 flex-wrap">';
            $actions .= '<a href="' . $showUrl . '" class="btn btn-xs btn-outline-custom" title="View"><i class="bi bi-eye"></i></a>';

            if ($canEditCustomer) {
                $actions .= '<button type="button" class="btn btn-xs btn-outline-custom edit-customer-btn" data-id="' . $sale->id . '" data-name="' . $rawCustomerName . '" title="Add / Edit Customer Name"><i class="bi bi-person-gear"></i></button>';
            }

            if ($isLocked && !$user->isOwner()) {
                if (!$activeReq) {
                    $actions .= '<button type="button" class="btn btn-xs btn-outline-warning text-dark request-handover-edit-btn" data-record-type="sale" data-record-id="' . $sale->id . '" data-record-label="Sale #SL-' . $sale->id . '" data-handover-no="' . e($handoverNo) . '" title="Request Owner Unlock to Edit or Return"><i class="bi bi-shield-lock"></i></button>';
                } elseif ($activeReq->status === 'approved' && $activeReq->action_type === 'return') {
                    $actions .= '<a href="' . route('sales-returns.create', $sale) . '" class="btn btn-xs btn-danger" title="Process Approved Sale Return"><i class="bi bi-arrow-counterclockwise"></i></a>';
                }
            } elseif ($isLocked && $user->isOwner() && $activeReq && $activeReq->status === 'pending') {
                $actions .= '<button type="button" class="btn btn-xs btn-success owner-approve-unlock-btn" data-request-id="' . $activeReq->id . '" data-label="Sale #SL-' . $sale->id . ' (' . e($activeReq->action_label) . ')" data-reason="' . e($activeReq->reason) . '" title="Approve Unlock Request"><i class="bi bi-unlock-fill"></i></button>';
                $actions .= '<button type="button" class="btn btn-xs btn-outline-danger owner-reject-unlock-btn" data-request-id="' . $activeReq->id . '" data-label="Sale #SL-' . $sale->id . '" title="Reject Unlock Request"><i class="bi bi-x-lg"></i></button>';
            }

            if ($sale->status === 'completed') {
                $actions .= '<a href="' . $receiptUrl . '" class="btn btn-xs btn-accent" title="Print Receipt"><i class="bi bi-receipt"></i></a>';
            } else {
                $actions .= '<button class="btn btn-xs btn-outline-secondary" disabled title="Receipt requires a completed sale."><i class="bi bi-receipt"></i></button>';
            }

            $actions .= '<button type="button" class="btn btn-xs btn-outline-custom toggle-details" data-id="' . $sale->id . '" title="Toggle Details"><i class="bi bi-chevron-down"></i></button>';
            $actions .= '</div>';

            $customerHtml = '<span class="customer-name-text">' . $customerName . '</span>';
            if ($canEditCustomer) {
                $customerHtml .= '<button type="button" class="btn btn-link btn-xs p-0 ms-1 edit-customer-btn" style="color:var(--accent);" data-id="' . $sale->id . '" data-name="' . $rawCustomerName . '" title="Add / Edit Customer Name"><i class="bi bi-pencil-square"></i></button>';
            }

            $data[] = [
                'iteration' => $iteration,
                'sale_id' => '#SL-' . $sale->id,
                'shop' => $shopName,
                'seller' => $sellerName,
                'customer' => $customerHtml,
                'items' => $itemsCountHtml,
                'payment_method' => $paymentMethod,
                'total_amount' => '<strong style="color:#3fb950;font-size:.9rem;">' . $reportRevenue . '</strong>',
                'status' => $statusBadge,
                'date' => $saleDate,
                'actions' => $actions,
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
            'totalRevenue' => $totalRevenue,
            'formattedTotalRevenue' => 'TZS ' . number_format($totalRevenue, 0),
            'paymentSummary' => [
                'cash' => 'TZS ' . number_format($paymentSummary['cash'], 0),
                'card' => 'TZS ' . number_format($paymentSummary['card'], 0),
                'mobile_money' => 'TZS ' . number_format($paymentSummary['mobile_money'], 0),
                'bank_transfer' => 'TZS ' . number_format($paymentSummary['bank_transfer'], 0),
            ],
        ]);
    }

    public function details(Sale $sale)
    {
        $user = Auth::user();
        if ($user->isOwner()) {
            if ($sale->is_admin_stock) {
                abort(403, 'Unauthorized action.');
            }
        } else {
            if ($sale->shop_id !== $user->shop_id) {
                abort(403, 'Unauthorized action.');
            }
        }

        $sale->load('items.item', 'items.components.item');

        return view('sales._details', compact('sale'));
    }

    public function create()
    {
        $user = Auth::user();
        $isOwner = $user->isOwner();

        // Retrieve all items in the system with their categories based on role and shop
        if ($isOwner) {
            $items = Item::with('category', 'components.childItem')->where('is_admin_item', false)->orderBy('item_name')->get();
        } else {
            $items = Item::with('category', 'components.childItem')
                ->where(function ($q) use ($user) {
                    $q->where('is_admin_item', false)
                      ->orWhere(function ($sq) use ($user) {
                          $sq->where('is_admin_item', true)
                             ->where('shop_id', $user->shop_id);
                      });
                })
                ->orderBy('item_name')
                ->get();
        }

        // Fetch all active stock records (both in stock and out of stock)
        if ($isOwner) {
            $activeStocks = \App\Models\MainStock::all()->groupBy('item_id');
        } else {
            $activeStocks = ShopStock::where('shop_id', $user->shop_id)->get()->groupBy('item_id');
        }

        $shopStocks = collect();
        $availablePosComponents = collect();

        foreach ($items as $item) {
            $itemStocks = $activeStocks->get($item->id);

            if ($itemStocks && $itemStocks->isNotEmpty()) {
                // Collect POS component candidates (enabled globally by Owner, available in this shop/main store stock)
                if ($item->is_pos_component) {
                    if ($isOwner) {
                        $totalRem = (int) $itemStocks->sum('remaining_quantity');
                        if ($totalRem > 0) {
                            $availablePosComponents->push([
                                'item_id'        => $item->id,
                                'item_name'      => $item->item_name,
                                'brand'          => $item->brand ?: '—',
                                'category'       => $item->category?->category_name ?: 'General',
                                'stock'          => $totalRem,
                                'is_admin_stock' => false,
                            ]);
                        }
                    } else {
                        $byAdminType = $itemStocks->groupBy(fn ($s) => (int) (bool) ($s->is_admin_stock ?? false));
                        foreach ($byAdminType as $isAdminFlag => $typeGroup) {
                            $totalRem = (int) $typeGroup->sum('remaining_quantity');
                            if ($totalRem > 0) {
                                $availablePosComponents->push([
                                    'item_id'        => $item->id,
                                    'item_name'      => $item->item_name,
                                    'brand'          => $item->brand ?: '—',
                                    'category'       => $item->category?->category_name ?: 'General',
                                    'stock'          => $totalRem,
                                    'is_admin_stock' => (bool) $isAdminFlag,
                                ]);
                            }
                        }
                    }
                }

                // Group batches by identical selling_price, buying_price, is_admin_stock, and sellable/pending status
                $subGroups = $itemStocks->groupBy(function ($stock) {
                    $sp = (string) floatval($stock->selling_price);
                    $bp = (string) floatval($stock->buying_price);
                    $admin = (int) (bool) ($stock->is_admin_stock ?? false);
                    $sellable = (int) (bool) ($stock->is_sellable ?? true);
                    $pending = (int) (bool) ($stock->is_price_pending ?? false);
                    $pendingSp = (string) floatval($stock->pending_selling_price ?? 0);
                    return "{$sp}_{$bp}_{$admin}_{$sellable}_{$pending}_{$pendingSp}";
                });

                foreach ($subGroups as $group) {
                    // Representative model instance for this group
                    $representative = clone $group->first();
                    $representative->remaining_quantity = (int) $group->sum('remaining_quantity');
                    $representative->setRelation('item', $item);
                    $shopStocks->push($representative);
                }
            } else {
                // Item has never been stocked. Create a temporary mock stock object.
                if ($isOwner) {
                    $stock = new \App\Models\MainStock([
                        'id' => 'item_' . $item->id,
                        'item_id' => $item->id,
                        'buying_price' => 0,
                        'selling_price' => 0,
                        'remaining_quantity' => 0,
                        'is_price_pending' => false,
                    ]);
                } else {
                    $stock = new ShopStock([
                        'id' => 'item_' . $item->id,
                        'item_id' => $item->id,
                        'buying_price' => 0,
                        'selling_price' => 0,
                        'remaining_quantity' => 0,
                        'is_price_pending' => false,
                        'is_sellable' => true,
                    ]);
                }
                $stock->setRelation('item', $item);
                $shopStocks->push($stock);
            }
        }

        $availablePosComponents = $availablePosComponents->sortBy('item_name')->values();

        return view('sales.create', compact('shopStocks', 'availablePosComponents'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isOwner = $user->isOwner();
        $isDraftProforma = $request->input('sale_status') === 'draft_proforma';

        $idempotencyKey = $request->input('idempotency_key');
        if ($idempotencyKey) {
            $existingSaleId = \Illuminate\Support\Facades\Cache::get("idempotency_sale_{$idempotencyKey}");
            if ($existingSaleId) {
                $existingSale = Sale::find($existingSaleId);
                if ($existingSale) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => true,
                            'message' => 'Sale already processed.',
                            'sale_id' => $existingSale->id,
                            'redirect_url' => route('sales.receipt', $existingSale->id)
                        ]);
                    }
                    if ($existingSale->status === 'draft_proforma') {
                        return redirect()->route('sales.show', $existingSale->id)
                            ->with('success', 'Proforma quote saved.');
                    }
                    return redirect()->route('sales.receipt', $existingSale->id)
                        ->with('success', 'Sale completed successfully!');
                }
            }
        }

        $request->validate([
            'idempotency_key'    => 'nullable|string|max:64',
            'customer_name'      => 'nullable|string|max:150',
            'payment_method'     => 'required|in:cash,card,mobile_money,bank_transfer',
            'items'              => 'required|array|min:1',
            'items.*.shop_stock_id' => [
                'required',
                function ($attribute, $value, $fail) use ($isDraftProforma, $isOwner) {
                    if (str_starts_with($value, 'custom_')) {
                        // Off-catalog custom item — only allowed in proforma
                        if (!$isDraftProforma) {
                            $fail('Custom off-catalog items can only be saved in proforma quotes.');
                        }
                    } elseif (str_starts_with($value, 'item_')) {
                        if (!$isDraftProforma) {
                            $fail('Items not in stock can only be saved in proforma quotes.');
                        }
                        $itemId = substr($value, 5);
                        if (!\App\Models\Item::where('id', $itemId)->exists()) {
                            $fail('Selected item does not exist.');
                        }
                    } else {
                        $table = $isOwner ? 'main_stocks' : 'shop_stocks';
                        if (!\Illuminate\Support\Facades\DB::table($table)->where('id', $value)->exists()) {
                            $fail('Selected stock record is invalid.');
                        }
                    }
                }
            ],
            'items.*.custom_name' => 'nullable|string|max:255',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.price'      => 'required|numeric|min:0',
            'sale_date'          => 'nullable|date|before_or_equal:today',
            'customer_id'        => 'nullable|string|max:50',
            'customer_po_box'    => 'nullable|string|max:150',
            'deliver_to'         => 'nullable|string|max:255',
            'delivery_date'      => 'nullable|date',
            'delivery_time'      => 'nullable|date_format:H:i',
            'validity_date'      => 'nullable|date',
            'terms_of_payment'   => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($request, $user, $isOwner, $isDraftProforma, $idempotencyKey) {
            $hasAdminStock = false;
            $hasNormalStock = false;

            if (!$isOwner) {
                foreach ($request->items as $cartItem) {
                    $stockId = $cartItem['shop_stock_id'];
                    $isCustom = str_starts_with($stockId, 'custom_');
                    $isMock = str_starts_with($stockId, 'item_');

                    if (!$isCustom && !$isMock) {
                        $stockRow = ShopStock::find($stockId);
                        if ($stockRow && $stockRow->is_admin_stock) {
                            $hasAdminStock = true;
                        } else {
                            $hasNormalStock = true;
                        }
                    } else {
                        $hasNormalStock = true;
                    }
                }
            }

            $isSaleAdminStock = $hasAdminStock && !$hasNormalStock;

            $totalAmount = 0;
            $saleItemsData = [];

            foreach ($request->items as $cartItem) {
                $stockId = $cartItem['shop_stock_id'];
                $isCustom = str_starts_with($stockId, 'custom_');

                if ($isCustom) {
                    // Off-catalog custom line item (proforma only)
                    $submittedPrice  = floatval($cartItem['price']);
                    $subtotal        = $cartItem['quantity'] * $submittedPrice;
                    $totalAmount    += $subtotal;

                    $saleItemsData[] = [
                        'is_custom'         => true,
                        'custom_name'       => $cartItem['custom_name'] ?? 'Custom Item',
                        'item_id'           => null,
                        'stock'             => null,
                        'quantity'          => $cartItem['quantity'],
                        'price'             => $submittedPrice,
                        'owner_cost_price'  => 0.0,
                        'owner_realized_sp' => 0.0,
                        'shop_cost_price'   => 0.0,
                        'shop_realized_sp'  => $submittedPrice,
                        'is_admin_stock'    => false,
                    ];
                    continue;
                }

                if (str_starts_with($stockId, 'item_')) {
                    $itemId = substr($stockId, 5);
                    $item = \App\Models\Item::findOrFail($itemId);

                    if ($isOwner) {
                        $stock = new \App\Models\MainStock([
                            'id' => $stockId, 'item_id' => $item->id,
                            'buying_price' => 0, 'selling_price' => 0, 'remaining_quantity' => 0,
                        ]);
                    } else {
                        $stock = new ShopStock([
                            'id' => $stockId, 'item_id' => $item->id,
                            'buying_price' => 0, 'selling_price' => 0, 'remaining_quantity' => 0,
                            'is_sellable' => true,
                        ]);
                    }
                    $stock->setRelation('item', $item);
                } else {
                    if ($isOwner) {
                        $stock = \App\Models\MainStock::findOrFail($stockId);
                    } else {
                        $stock = ShopStock::findOrFail($stockId);
                        if (!$stock->is_sellable) {
                            throw new \Exception("Cannot sell {$stock->item->item_name} as it is locked pending price update.");
                        }
                    }
                }

                if (!str_starts_with($stockId, 'item_') && !$isDraftProforma) {
                    if ($isOwner) {
                        $availableStock = (int) \App\Models\MainStock::where('item_id', $stock->item_id)->sum('remaining_quantity');
                    } else {
                        $availableStock = (int) ShopStock::where('shop_id', $user->shop_id)
                            ->where('item_id', $stock->item_id)
                            ->where('is_admin_stock', (bool) ($stock->is_admin_stock ?? false))
                            ->sum('remaining_quantity');
                    }

                    if ($cartItem['quantity'] > $availableStock) {
                        throw new \Exception("Insufficient stock for: {$stock->item->item_name}. Requested: {$cartItem['quantity']}, Available: {$availableStock}");
                    }
                }

                $submittedPrice = floatval($cartItem['price']);
                if (!$isDraftProforma) {
                    if ($user->canAccessAdminPos()) {
                        if ($submittedPrice < floatval($stock->buying_price)) {
                            throw new \Exception("Price for {$stock->item->item_name} cannot be less than buying price TZS " . number_format($stock->buying_price, 0));
                        }
                    } else {
                        if ($submittedPrice < floatval($stock->selling_price)) {
                            throw new \Exception("Price for {$stock->item->item_name} cannot be less than dedicated selling price TZS " . number_format($stock->selling_price, 0));
                        }
                    }
                }

                $ownerCostPrice = 0.0; $ownerRealizedSp = 0.0;
                $shopCostPrice  = 0.0; $shopRealizedSp  = $submittedPrice;
                $itemIsAdminStock = false;

                $latestMainStock = \App\Models\MainStock::where('item_id', $stock->item_id)
                    ->orderByDesc('date_received')->first();

                if (!str_starts_with($stockId, 'item_')) {
                    if ($isOwner) {
                        $ownerCostPrice = floatval($stock->buying_price);
                        $ownerRealizedSp = $submittedPrice;
                        $shopCostPrice   = floatval($stock->buying_price);
                    } else {
                        $itemIsAdminStock = (bool) ($stock->is_admin_stock ?? false);
                        if ($itemIsAdminStock) {
                            $ownerCostPrice  = floatval($stock->buying_price);
                            $ownerRealizedSp = floatval($stock->selling_price);
                        } else {
                            $ownerCostPrice  = floatval($latestMainStock?->buying_price ?? 0);
                            $ownerRealizedSp = floatval($latestMainStock?->selling_price ?? 0);
                        }
                        $shopCostPrice   = floatval($stock->buying_price);
                    }
                } else {
                    $ownerCostPrice  = floatval($latestMainStock?->buying_price ?? 0);
                    $ownerRealizedSp = floatval($latestMainStock?->selling_price ?? 0);
                    $shopCostPrice   = $isOwner ? $ownerCostPrice
                        : floatval(ShopStock::where('item_id', $stock->item_id)->where('shop_id', $user->shop_id)->first()?->buying_price ?? $ownerRealizedSp);
                }

                $totalAmount += $cartItem['quantity'] * $submittedPrice;

                $saleItemsData[] = [
                    'is_custom'         => false,
                    'custom_name'       => null,
                    'item_id'           => $stock->item_id,
                    'stock'             => $stock,
                    'quantity'          => $cartItem['quantity'],
                    'price'             => $submittedPrice,
                    'owner_cost_price'  => $ownerCostPrice,
                    'owner_realized_sp' => $ownerRealizedSp,
                    'shop_cost_price'   => $shopCostPrice,
                    'shop_realized_sp'  => $shopRealizedSp,
                    'is_admin_stock'    => $itemIsAdminStock,
                ];
            }

            $sale = Sale::create([
                'shop_id'           => $isOwner ? null : $user->shop_id,
                'seller_id'         => $user->id,
                'customer_name'     => $request->customer_name,
                'total_amount'      => $totalAmount,
                'payment_method'    => $request->payment_method,
                'sale_date'         => $request->input('sale_date', now()->toDateString()),
                'status'            => $isDraftProforma ? 'draft_proforma' : 'completed',
                'customer_id'       => $request->customer_id,
                'customer_po_box'   => $request->customer_po_box,
                'deliver_to'        => $request->deliver_to,
                'delivery_date'     => $request->delivery_date,
                'delivery_time'     => $request->delivery_time,
                'validity_date'     => $request->validity_date,
                'terms_of_payment'  => $request->terms_of_payment,
                'is_admin_stock'    => $isSaleAdminStock,
            ]);

            foreach ($request->items as $index => $cartItem) {
                $data = $saleItemsData[$index];

                $parentSaleItem = SaleItem::create([
                    'sale_id'           => $sale->id,
                    'item_id'           => $data['item_id'],
                    'custom_name'       => $data['custom_name'],
                    'quantity'          => $data['quantity'],
                    'selling_price'     => $data['price'],
                    'owner_cost_price'  => $data['owner_cost_price'],
                    'owner_realized_sp' => $data['owner_realized_sp'],
                    'shop_cost_price'   => $data['shop_cost_price'],
                    'shop_realized_sp'  => $data['shop_realized_sp'],
                    'is_admin_stock'    => $data['is_admin_stock'],
                ]);

                if (!$data['is_custom']) {
                    // If the parent item is a physical leaf item (has no static DB components), deduct its physical stock
                    if (!$isDraftProforma && !$parentSaleItem->item->components()->exists()) {
                        $parentSaleItem->item->deductStock(
                            $isOwner ? null : $user->shop_id,
                            $parentSaleItem->quantity,
                            $user->id,
                            $sale->id,
                            (bool) $data['is_admin_stock'],
                            $request->customer_name ?? 'Walk-in Customer',
                            null,
                            $parentSaleItem->id
                        );
                    }

                    // Check if customized components were submitted in the request
                    if (isset($cartItem['components']) && is_array($cartItem['components'])) {
                        foreach ($cartItem['components'] as $componentData) {
                            $childItem = Item::findOrFail($componentData['item_id']);
                            $childQty = intval($componentData['quantity']);

                            if (!$childItem->is_pos_component) {
                                $isStaticRecipeComponent = $parentSaleItem->item_id
                                    ? \App\Models\ItemComponent::where('parent_item_id', $parentSaleItem->item_id)
                                        ->where('component_item_id', $childItem->id)
                                        ->exists()
                                    : false;
                                if (!$isStaticRecipeComponent) {
                                    throw new \Exception("\"{$childItem->item_name}\" is not enabled to be added as a POS component.");
                                }
                            }

                            // Calculate prices for the component (selling price is 0 since it is included)
                            $ownerCostPrice = 0.0;
                            $shopCostPrice = 0.0;

                            if ($isOwner) {
                                $latestMainStock = MainStock::where('item_id', $childItem->id)
                                    ->orderByDesc('date_received')->first();
                                $ownerCostPrice = floatval($latestMainStock?->buying_price ?? 0);
                                $shopCostPrice = $ownerCostPrice;
                            } else {
                                $stockRow = ShopStock::where('shop_id', $user->shop_id)
                                    ->where('item_id', $childItem->id)
                                    ->where('is_admin_stock', $data['is_admin_stock'])
                                    ->first();
                                $shopCostPrice = floatval($stockRow?->buying_price ?? 0);

                                $latestMainStock = MainStock::where('item_id', $childItem->id)
                                    ->orderByDesc('date_received')->first();
                                $ownerCostPrice = floatval($latestMainStock?->buying_price ?? 0);
                            }

                            // Save as a child sale item
                            $childSaleItem = SaleItem::create([
                                'sale_id'           => $sale->id,
                                'parent_id'         => $parentSaleItem->id,
                                'item_id'           => $childItem->id,
                                'quantity'          => $childQty,
                                'selling_price'     => 0.0,
                                'owner_cost_price'  => 0.0,
                                'owner_realized_sp' => 0.0,
                                'shop_cost_price'   => 0.0,
                                'shop_realized_sp'  => 0.0,
                                'is_admin_stock'    => $data['is_admin_stock'],
                            ]);

                            // Deduct component stock
                            if (!$isDraftProforma) {
                                $childItem->deductStock(
                                    $isOwner ? null : $user->shop_id,
                                    $childQty,
                                    $user->id,
                                    $sale->id,
                                    (bool) $data['is_admin_stock'],
                                    $request->customer_name ?? 'Walk-in Customer',
                                    $parentSaleItem->item,
                                    $childSaleItem->id
                                );
                            }
                        }
                    } else {
                        // No custom components submitted - check if this item has default components in DB
                        if ($parentSaleItem->item && $parentSaleItem->item->components()->exists()) {
                            foreach ($parentSaleItem->item->components as $component) {
                                $childItem = $component->childItem;
                                if (!$childItem) continue;

                                $childQty = $parentSaleItem->quantity * $component->quantity;

                                // Resolve prices
                                $ownerCostPrice = 0.0;
                                $shopCostPrice = 0.0;

                                if ($isOwner) {
                                    $latestMainStock = MainStock::where('item_id', $childItem->id)
                                        ->orderByDesc('date_received')->first();
                                    $ownerCostPrice = floatval($latestMainStock?->buying_price ?? 0);
                                    $shopCostPrice = $ownerCostPrice;
                                } else {
                                    $stockRow = ShopStock::where('shop_id', $user->shop_id)
                                        ->where('item_id', $childItem->id)
                                        ->where('is_admin_stock', $data['is_admin_stock'])
                                        ->first();
                                    $shopCostPrice = floatval($stockRow?->buying_price ?? 0);

                                    $latestMainStock = MainStock::where('item_id', $childItem->id)
                                        ->orderByDesc('date_received')->first();
                                    $ownerCostPrice = floatval($latestMainStock?->buying_price ?? 0);
                                }

                                $defaultChildSaleItem = SaleItem::create([
                                    'sale_id'           => $sale->id,
                                    'parent_id'         => $parentSaleItem->id,
                                    'item_id'           => $childItem->id,
                                    'quantity'          => $childQty,
                                    'selling_price'     => 0.0,
                                    'owner_cost_price'  => 0.0,
                                    'owner_realized_sp' => 0.0,
                                    'shop_cost_price'   => 0.0,
                                    'shop_realized_sp'  => 0.0,
                                    'is_admin_stock'    => $data['is_admin_stock'],
                                ]);

                                if (!$isDraftProforma) {
                                    $childItem->deductStock(
                                        $isOwner ? null : $user->shop_id,
                                        $childQty,
                                        $user->id,
                                        $sale->id,
                                        (bool) $data['is_admin_stock'],
                                        $request->customer_name ?? 'Walk-in Customer',
                                        $parentSaleItem->item,
                                        $defaultChildSaleItem->id
                                    );
                                }
                            }
                        }
                    }
                }
            }

            session(['last_sale_id' => $sale->id]);

            if ($idempotencyKey) {
                \Illuminate\Support\Facades\Cache::put("idempotency_sale_{$idempotencyKey}", $sale->id, now()->addMinutes(10));
            }
        });

        $saleId = session('last_sale_id');

        if ($isDraftProforma) {
            return redirect()->route('sales.show', $saleId)
                ->with('success', 'Proforma quote saved. You can print the Proforma Invoice or Delivery Note from this page.');
        }

        $printerEnabled = \App\Models\Setting::get('printer_enabled_user_' . $user->id, '1');
        if ($printerEnabled === '0') {
            return redirect()->route('sales.index')
                ->with('success', 'Sale completed successfully.');
        }

        return redirect()->route('sales.receipt', $saleId)
            ->with('success', 'Sale completed successfully.');
    }

    public function show(Sale $sale)
    {
        $sale->load('shop', 'seller', 'items.item.category', 'items.item.components.childItem');
        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale, Request $request)
    {
        $sale->load('shop', 'seller', 'items.item', 'items.components');

        $ownerHeader = [
            'name'     => \App\Models\Setting::get('system_name', 'AMSTROOM'),
            'slogan'   => \App\Models\Setting::get('slogan', ''),
            'subtitle' => 'Main Store (Owner HQ)',
            'location' => \App\Models\Setting::get('company_address', 'Main Store / HQ'),
            'phone'    => \App\Models\Setting::get('company_phone', \App\Models\Setting::get('phone', '+255700000001')),
            'logo'     => \App\Models\Setting::get('logo'),
        ];

        $adminHeader = [
            'name'     => $sale->shop?->shop_name ?? (\App\Models\Setting::get('system_name', 'AMSTROOM') . ' (Admin)'),
            'slogan'   => $sale->shop?->slogan ?: \App\Models\Setting::get('slogan', ''),
            'subtitle' => $sale->shop ? 'Shop / Branch Store' : 'Main Admin Store',
            'location' => $sale->shop?->location ?? $sale->shop?->address ?? \App\Models\Setting::get('company_address', 'Main Store / HQ'),
            'phone'    => $sale->shop?->phone ?? \App\Models\Setting::get('company_phone', '+255700000001'),
            'logo'     => $sale->shop?->logo ?: \App\Models\Setting::get('logo'),
        ];


        $initialHeader = $request->query('header', $sale->shop_id ? 'admin' : 'owner');

        return view('sales.receipt', compact('sale', 'ownerHeader', 'adminHeader', 'initialHeader'));
    }


    public function invoice(Sale $sale)
    {
        if ($sale->status !== 'completed') {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'An Invoice can only be printed for a completed sale. Convert this proforma to a sale first.');
        }

        $sale->load('shop', 'seller', 'items.item.category', 'items.components');
        $shop = $sale->shop;
        $company = [
            'name'         => $shop ? ($shop->shop_name ?: \App\Models\Setting::get('system_name', 'AMSTROOM')) : \App\Models\Setting::get('system_name', 'AMSTROOM'),
            'slogan'       => $shop ? ($shop->slogan ?: \App\Models\Setting::get('slogan', '')) : \App\Models\Setting::get('slogan', ''),
            'tin'          => $shop ? ($shop->tin_number ?: \App\Models\Setting::get('company_tin', '')) : \App\Models\Setting::get('company_tin', ''),
            'address'      => $shop ? ($shop->address ?: \App\Models\Setting::get('company_address', '')) : \App\Models\Setting::get('company_address', ''),
            'bank_name'    => $shop ? ($shop->bank_name ?: \App\Models\Setting::get('company_bank_name', '')) : \App\Models\Setting::get('company_bank_name', ''),
            'bank_account' => $shop ? ($shop->bank_account ?: \App\Models\Setting::get('company_bank_account', '')) : \App\Models\Setting::get('company_bank_account', ''),
            'logo'         => $shop ? ($shop->logo ?: \App\Models\Setting::get('logo')) : \App\Models\Setting::get('logo'),
        ];
        return view('sales.invoice', compact('sale', 'company'));
    }

    public function proforma(Sale $sale)
    {
        $sale->load('shop', 'seller', 'items.item.category', 'items.components');
        $shop = $sale->shop;
        $company = [
            'name'         => $shop ? ($shop->shop_name ?: \App\Models\Setting::get('system_name', 'AMSTROOM')) : \App\Models\Setting::get('system_name', 'AMSTROOM'),
            'slogan'       => $shop ? ($shop->slogan ?: \App\Models\Setting::get('slogan', '')) : \App\Models\Setting::get('slogan', ''),
            'tin'          => $shop ? ($shop->tin_number ?: \App\Models\Setting::get('company_tin', '')) : \App\Models\Setting::get('company_tin', ''),
            'address'      => $shop ? ($shop->address ?: \App\Models\Setting::get('company_address', '')) : \App\Models\Setting::get('company_address', ''),
            'bank_name'    => $shop ? ($shop->bank_name ?: \App\Models\Setting::get('company_bank_name', '')) : \App\Models\Setting::get('company_bank_name', ''),
            'bank_account' => $shop ? ($shop->bank_account ?: \App\Models\Setting::get('company_bank_account', '')) : \App\Models\Setting::get('company_bank_account', ''),
            'logo'         => $shop ? ($shop->logo ?: \App\Models\Setting::get('logo')) : \App\Models\Setting::get('logo'),
        ];
        return view('sales.proforma', compact('sale', 'company'));
    }

    public function deliveryNote(Sale $sale)
    {
        if ($sale->status !== 'completed') {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'A Delivery Note can only be printed for a completed sale. Stock must be committed before goods can be dispatched.');
        }

        $sale->load('shop', 'seller', 'items.item.category', 'items.components');
        $shop = $sale->shop;
        $company = [
            'name'    => $shop ? ($shop->shop_name ?: \App\Models\Setting::get('system_name', 'AMSTROOM')) : \App\Models\Setting::get('system_name', 'AMSTROOM'),
            'slogan'  => $shop ? ($shop->slogan ?: \App\Models\Setting::get('slogan', '')) : \App\Models\Setting::get('slogan', ''),
            'tin'     => $shop ? ($shop->tin_number ?: \App\Models\Setting::get('company_tin', '')) : \App\Models\Setting::get('company_tin', ''),
            'address' => $shop ? ($shop->address ?: \App\Models\Setting::get('company_address', '')) : \App\Models\Setting::get('company_address', ''),
            'logo'    => $shop ? ($shop->logo ?: \App\Models\Setting::get('logo')) : \App\Models\Setting::get('logo'),
        ];
        return view('sales.delivery_note', compact('sale', 'company'));
    }

    public function convertToSale(Sale $sale)
    {
        if ($sale->status !== 'draft_proforma') {
            return back()->with('error', 'This sale is already completed.');
        }

        $user = Auth::user();
        $isOwner = $user->isOwner();

        try {
            DB::transaction(function () use ($sale, $user, $isOwner) {
                foreach ($sale->items as $saleItem) {
                    // 1. If it's a custom off-catalog item, register it first
                    if (!$saleItem->item_id) {
                        $category = \App\Models\Category::firstOrCreate(['category_name' => 'General']);
                        $item = \App\Models\Item::create([
                            'item_name' => $saleItem->custom_name ?? 'Custom Item',
                            'category_id' => $category->id,
                        ]);
                        $saleItem->update(['item_id' => $item->id]);
                    }

                    // 2. Resolve and auto-receive/stock any missing quantities
                    if ($isOwner) {
                        $stock = \App\Models\MainStock::where('item_id', $saleItem->item_id)->first();

                        if (!$stock) {
                            $stock = \App\Models\MainStock::create([
                                'item_id' => $saleItem->item_id,
                                'buying_price' => 0,
                                'selling_price' => $saleItem->selling_price,
                                'stocked_quantity' => $saleItem->quantity,
                                'remaining_quantity' => $saleItem->quantity,
                                'date_received' => now()->toDateString(),
                            ]);
                            StockLog::create([
                                'item_id' => $saleItem->item_id,
                                'from_location' => 'Supplier (Auto-Stock for Proforma)',
                                'to_location' => 'Main Warehouse',
                                'quantity' => $saleItem->quantity,
                                'transaction_type' => 'STOCK_RECEIVED',
                                'performed_by' => $user->id,
                                'date' => now()->toDateString(),
                                'notes' => "Auto-stocked for Proforma #{$sale->id} conversion",
                            ]);
                        } elseif ($stock->remaining_quantity < $saleItem->quantity) {
                            $diff = $saleItem->quantity - $stock->remaining_quantity;
                            $stock->increment('stocked_quantity', $diff);
                            $stock->increment('remaining_quantity', $diff);
                            StockLog::create([
                                'item_id' => $saleItem->item_id,
                                'from_location' => 'Supplier (Auto-Stock for Proforma)',
                                'to_location' => 'Main Warehouse',
                                'quantity' => $diff,
                                'transaction_type' => 'STOCK_RECEIVED',
                                'performed_by' => $user->id,
                                'date' => now()->toDateString(),
                                'notes' => "Auto-stocked for Proforma #{$sale->id} conversion",
                            ]);
                        }
                    } else {
                        $stock = \App\Models\ShopStock::where('item_id', $saleItem->item_id)
                            ->where('shop_id', $user->shop_id)->first();

                        if (!$stock) {
                            $shopName = $user->shop->shop_name ?? 'Shop';
                            $stock = \App\Models\ShopStock::create([
                                'shop_id' => $user->shop_id,
                                'item_id' => $saleItem->item_id,
                                'buying_price' => 0,
                                'selling_price' => $saleItem->selling_price,
                                'quantity' => $saleItem->quantity,
                                'remaining_quantity' => $saleItem->quantity,
                                'is_sellable' => true,
                                'date_received' => now()->toDateString(),
                            ]);
                            StockLog::create([
                                'item_id' => $saleItem->item_id,
                                'from_location' => 'Supplier (Auto-Stock for Proforma)',
                                'to_location' => $shopName,
                                'quantity' => $saleItem->quantity,
                                'transaction_type' => 'STOCK_RECEIVED',
                                'performed_by' => $user->id,
                                'date' => now()->toDateString(),
                                'notes' => "Auto-stocked for Proforma #{$sale->id} conversion",
                            ]);
                        } elseif ($stock->remaining_quantity < $saleItem->quantity) {
                            $diff = $saleItem->quantity - $stock->remaining_quantity;
                            $shopName = $stock->shop->shop_name ?? $user->shop->shop_name ?? 'Shop';
                            $stock->increment('quantity', $diff);
                            $stock->increment('remaining_quantity', $diff);
                            StockLog::create([
                                'item_id' => $saleItem->item_id,
                                'from_location' => 'Supplier (Auto-Stock for Proforma)',
                                'to_location' => $shopName,
                                'quantity' => $diff,
                                'transaction_type' => 'STOCK_RECEIVED',
                                'performed_by' => $user->id,
                                'date' => now()->toDateString(),
                                'notes' => "Auto-stocked for Proforma #{$sale->id} conversion",
                            ]);
                        }
                    }

                    // 3. Deduct stock for completed sale
                    // If the parent sale item has explicit components saved in the database,
                    // we don't deduct stock for the parent itself. The explicit components will be deducted when the loop reaches them.
                    $hasExplicitComponents = $saleItem->components()->exists();
                    if (!$hasExplicitComponents) {
                        $saleItem->item->deductStock(
                            $isOwner ? null : $user->shop_id,
                            $saleItem->quantity,
                            $user->id,
                            $sale->id,
                            (bool) ($saleItem->is_admin_stock ?? false),
                            $sale->customer_name ?? 'Walk-in Customer',
                            null,
                            $saleItem->id
                        );
                    }
                }

                $sale->update(['status' => 'completed', 'sale_date' => now()->toDateString()]);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to convert proforma to sale: ' . $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Proforma converted to a completed sale. Stock has been auto-received and committed.');
    }

    public function updateCustomer(Request $request, Sale $sale)
    {
        $user = Auth::user();
        if (!$user->isOwner() && $sale->shop_id !== $user->shop_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($sale->isLockedByHandover() && !$sale->canMutateUnderHandover($user, 'edit')) {
            abort(403, 'This sale is locked by a submitted Cash Handover. Please request edit approval from the Owner first.');
        }

        $request->validate([
            'customer_name' => 'nullable|string|max:150',
        ]);

        $sale->update([
            'customer_name' => $request->customer_name,
        ]);

        if ($sale->isLockedByHandover() && !$user->isOwner()) {
            $sale->approvedHandoverUnlock('edit')?->markConsumed();
        }

        return back()->with('success', 'Customer name updated successfully.');
    }

    /**
     * Get available stock items that can be attached as components to a sale item
     */
    public function availableComponents(Sale $sale, SaleItem $saleItem)
    {
        $user = Auth::user();
        if (!$user->isOwner() && $sale->shop_id !== $user->shop_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($sale->isLockedByHandover() && !$sale->canMutateUnderHandover($user, 'edit')) {
            return response()->json([
                'success' => false,
                'message' => 'This sale is locked by a submitted Cash Handover. Please request edit approval from the Owner first.',
            ], 403);
        }

        if ($saleItem->sale_id !== $sale->id || $saleItem->parent_id !== null) {
            abort(404, 'Invalid sale item.');
        }

        if ($sale->shop_id) {
            $stocks = ShopStock::with('item.category')
                ->where('shop_id', $sale->shop_id)
                ->where('remaining_quantity', '>', 0)
                ->where('is_admin_stock', (bool) $saleItem->is_admin_stock)
                ->whereHas('item', fn ($q) => $q->where('is_pos_component', true))
                ->get()
                ->groupBy('item_id')
                ->map(function ($batches) {
                    $first = $batches->first();
                    return [
                        'id'             => $first->item_id,
                        'item_name'      => $first->item?->item_name ?? 'Unknown',
                        'brand'          => $first->item?->brand ?: '—',
                        'category'       => $first->item?->category?->category_name ?: 'General',
                        'stock'          => (int) $batches->sum('remaining_quantity'),
                        'is_admin_stock' => (bool) $first->is_admin_stock,
                    ];
                })
                ->sortBy('item_name')
                ->values();

            $items = $stocks;
        } else {
            $stocks = MainStock::with('item.category')
                ->where('remaining_quantity', '>', 0)
                ->whereHas('item', fn ($q) => $q->where('is_pos_component', true))
                ->get()
                ->groupBy('item_id')
                ->map(function ($batches) {
                    $first = $batches->first();
                    return [
                        'id'             => $first->item_id,
                        'item_name'      => $first->item?->item_name ?? 'Unknown',
                        'brand'          => $first->item?->brand ?: '—',
                        'category'       => $first->item?->category?->category_name ?: 'General',
                        'stock'          => (int) $batches->sum('remaining_quantity'),
                        'is_admin_stock' => false,
                    ];
                })
                ->sortBy('item_name')
                ->values();

            $items = $stocks;
        }

        return response()->json([
            'success' => true,
            'items'   => $items,
        ]);
    }

    /**
     * Add a component to an existing sale item after the sale has been conducted
     */
    public function addComponent(Request $request, Sale $sale, SaleItem $saleItem)
    {
        $user = Auth::user();
        if (!$user->isOwner() && $sale->shop_id !== $user->shop_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($sale->isLockedByHandover() && !$sale->canMutateUnderHandover($user, 'edit')) {
            $lockMsg = 'This sale is locked by a submitted Cash Handover. Please request edit approval from the Owner first.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $lockMsg], 403);
            }
            abort(403, $lockMsg);
        }

        if ($saleItem->sale_id !== $sale->id || $saleItem->parent_id !== null) {
            abort(404, 'Invalid sale item.');
        }

        $request->validate([
            'component_item_id' => 'required|integer|exists:items,id',
            'quantity'          => 'required|integer|min:1',
        ]);

        $componentItem = Item::findOrFail($request->component_item_id);
        $qty = (int) $request->quantity;

        if (!$componentItem->is_pos_component) {
            $notAllowedMsg = "\"{$componentItem->item_name}\" is not enabled to be added as a POS component.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $notAllowedMsg], 422);
            }
            return back()->with('error', $notAllowedMsg);
        }

        // Check stock availability if sale is completed
        if ($sale->status === 'completed') {
            if ($sale->shop_id) {
                $availableStock = (int) ShopStock::where('shop_id', $sale->shop_id)
                    ->where('item_id', $componentItem->id)
                    ->where('is_admin_stock', (bool) $saleItem->is_admin_stock)
                    ->sum('remaining_quantity');
            } else {
                $availableStock = (int) MainStock::where('item_id', $componentItem->id)
                    ->sum('remaining_quantity');
            }

            if ($availableStock < $qty) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => "Insufficient stock for {$componentItem->item_name}. Available: {$availableStock}",
                    ], 422);
                }
                return back()->with('error', "Insufficient stock for {$componentItem->item_name}. Available: {$availableStock}");
            }
        }

        try {
            DB::transaction(function () use ($sale, $saleItem, $componentItem, $qty, $user) {
                $latestMainStock = MainStock::where('item_id', $componentItem->id)->orderByDesc('date_received')->first();
                $ownerCostPrice = floatval($latestMainStock?->buying_price ?? 0);

                if ($sale->shop_id) {
                    $stockRow = ShopStock::where('shop_id', $sale->shop_id)
                        ->where('item_id', $componentItem->id)
                        ->where('is_admin_stock', (bool) $saleItem->is_admin_stock)
                        ->first();
                    $shopCostPrice = floatval($stockRow?->buying_price ?? $ownerCostPrice);
                } else {
                    $shopCostPrice = $ownerCostPrice;
                }

                $existingComponent = SaleItem::where('sale_id', $sale->id)
                    ->where('parent_id', $saleItem->id)
                    ->where('item_id', $componentItem->id)
                    ->first();

                if ($existingComponent) {
                    $existingComponent->increment('quantity', $qty);
                    $targetSaleItem = $existingComponent;
                } else {
                    $targetSaleItem = SaleItem::create([
                        'sale_id'           => $sale->id,
                        'parent_id'         => $saleItem->id,
                        'item_id'           => $componentItem->id,
                        'quantity'          => $qty,
                        'selling_price'     => 0.0,
                        'owner_cost_price'  => 0.0,
                        'owner_realized_sp' => 0.0,
                        'shop_cost_price'   => 0.0,
                        'shop_realized_sp'  => 0.0,
                        'is_admin_stock'    => (bool) $saleItem->is_admin_stock,
                    ]);
                }

                if ($sale->status === 'completed') {
                    $componentItem->deductStock(
                        $sale->shop_id,
                        $qty,
                        $user->id,
                        $sale->id,
                        (bool) $saleItem->is_admin_stock,
                        $sale->customer_name ?? 'Walk-in Customer',
                        $saleItem->item,
                        $targetSaleItem->id
                    );
                }

                // Notify Owner(s)
                $owners = User::whereIn('role', ['owner', 'system_admin'])->get();
                $shopName = $sale->shop?->shop_name ?? ($sale->shop_id ? 'Shop' : 'Main Store');
                $parentName = $saleItem->display_name;
                $performerName = $user->name;

                foreach ($owners as $owner) {
                    Notification::create([
                        'user_id' => $owner->id,
                        'title'   => "Component Added to Sale #{$sale->id}",
                        'message' => "{$performerName}" . ($sale->shop_id ? " ({$shopName})" : "") . " added {$qty}x \"{$componentItem->item_name}\" as a component to \"{$parentName}\" on Sale #{$sale->id}.",
                    ]);
                }

                if ($sale->isLockedByHandover() && !$user->isOwner()) {
                    $sale->approvedHandoverUnlock('edit')?->markConsumed();
                }
            });
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Failed to add component: ' . $e->getMessage()], 500);
            }
            return back()->with('error', 'Failed to add component: ' . $e->getMessage());
        }

        $successMsg = "Component '{$componentItem->item_name}' added successfully to {$saleItem->display_name}. The owner has been notified.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Remove a component from a sale item after sale
     */
    public function removeComponent(Request $request, Sale $sale, SaleItem $componentItem)
    {
        $user = Auth::user();
        if (!$user->isOwner() && $sale->shop_id !== $user->shop_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($sale->isLockedByHandover() && !$sale->canMutateUnderHandover($user, 'edit')) {
            $lockMsg = 'This sale is locked by a submitted Cash Handover. Please request edit approval from the Owner first.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $lockMsg], 403);
            }
            abort(403, $lockMsg);
        }

        if ($componentItem->sale_id !== $sale->id || $componentItem->parent_id === null) {
            abort(404, 'Invalid component item.');
        }

        try {
            DB::transaction(function () use ($sale, $componentItem, $user) {
                if ($sale->status === 'completed') {
                    StockAllocationService::restoreComponentAllocations($sale, $componentItem, $user->id);
                }

                $componentItem->delete();

                if ($sale->isLockedByHandover() && !$user->isOwner()) {
                    $sale->approvedHandoverUnlock('edit')?->markConsumed();
                }
            });
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Failed to remove component: ' . $e->getMessage()], 500);
            }
            return back()->with('error', 'Failed to remove component: ' . $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Component removed and stock restored successfully.',
            ]);
        }

        return back()->with('success', 'Component removed and stock restored successfully.');
    }
}


