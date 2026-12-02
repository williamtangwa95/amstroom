@extends('layouts.app')
@section('title', 'Shop Inventory')
@section('page-title', 'Shop Stock')
@section('breadcrumb')
<li class="breadcrumb-item active">Shop Stock</li>
@endsection
@section('content')
<style>
    .ss-table-card {
        overflow: hidden;
    }
    .ss-table-card #shopStockTable_wrapper {
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
    }
    .ss-table-card #shopStockTable_wrapper > .row:first-child,
    .ss-table-card #shopStockTable_wrapper > .row:last-child {
        padding-left: 0.25rem;
        padding-right: 0.25rem;
    }
    .ss-table-card #shopStockTable_wrapper .dataTables_length,
    .ss-table-card #shopStockTable_wrapper .dataTables_filter,
    .ss-table-card #shopStockTable_wrapper .dataTables_info,
    .ss-table-card #shopStockTable_wrapper .dataTables_paginate {
        padding-left: 0.25rem;
        padding-right: 0.25rem;
    }
    #shopStockTable {
        width: 100% !important;
        max-width: 100% !important;
        font-size: 0.8rem;
    }
    #shopStockTable > :not(caption) > * > * {
        padding: 0.58rem 0.45rem;
        vertical-align: middle;
    }
    #shopStockTable thead th {
        font-size: 0.68rem !important;
        letter-spacing: 0.03em !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        vertical-align: middle !important;
    }
    #shopStockTable thead th.sorting,
    #shopStockTable thead th.sorting_asc,
    #shopStockTable thead th.sorting_desc {
        padding-right: 1.25rem !important;
    }
    #shopStockTable th.check-col,
    #shopStockTable td.check-col {
        width: 30px;
        padding-left: 0.35rem;
        padding-right: 0.35rem;
    }
    #shopStockTable th.iter-col,
    #shopStockTable td.iter-col {
        width: 38px;
        white-space: nowrap;
    }
    #shopStockTable.dtr-inline.collapsed th.iter-col,
    #shopStockTable.dtr-inline.collapsed td.iter-col {
        width: 56px;
    }
    #shopStockTable th.shop-col,
    #shopStockTable td.shop-col {
        max-width: 120px;
        font-size: 0.76rem;
        line-height: 1.25;
        white-space: normal;
        word-break: break-word;
    }
    #shopStockTable th.product-col,
    #shopStockTable td.product-col {
        min-width: 155px;
        white-space: normal;
    }
    #shopStockTable th.cat-col,
    #shopStockTable td.cat-col {
        white-space: nowrap;
    }
    #shopStockTable th.qty-col,
    #shopStockTable td.qty-col,
    #shopStockTable th.alert-col,
    #shopStockTable td.alert-col {
        white-space: nowrap;
    }
    #shopStockTable th.price-col,
    #shopStockTable td.price-col {
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
        font-size: 0.78rem;
        font-weight: 600;
    }
    #shopStockTable th.actions-col,
    #shopStockTable td.actions-col {
        white-space: nowrap !important;
        text-align: right;
    }
    #shopStockTable .ss-row-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.25rem;
        flex-wrap: nowrap;
    }
    #shopStockTable tr.child .dtr-data .ss-row-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-start;
        gap: 0.35rem;
        width: 100%;
    }
    #shopStockTable .ss-comp-switch {
        display: inline-flex;
        align-items: center;
        margin: 0 0 0 0.15rem;
        padding-left: 2.1em;
        min-height: auto;
    }
    #shopStockTable .ss-comp-switch .form-check-input {
        cursor: pointer;
        width: 28px;
        height: 15px;
        margin-top: 0;
        margin-left: -2.1em;
    }
    #shopStockTable .bi {
        font-size: 0.76rem !important;
    }
    #shopStockTable .btn .bi {
        font-size: 0.72rem !important;
    }
    #shopStockTable .btn,
    #shopStockTable .btn-xs {
        padding: 3px 6px !important;
        font-size: 0.74rem !important;
        line-height: 1.25 !important;
        min-height: auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    /* ════════════════════════════════════════════════════════════════
       HIGH-SPECIFICITY DATATABLES RESPONSIVE DRAWER OVERRIDES
       ════════════════════════════════════════════════════════════════ */
    table.dataTable#shopStockTable > tbody > tr.child {
        background: var(--card-bg) !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child td.child {
        padding: 0.75rem 0.5rem !important;
        background: var(--card-bg) !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
        box-sizing: border-box !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 0.5rem !important;
        width: 100% !important;
        padding: 0.45rem 0.35rem !important;
        border-bottom: 1px dashed var(--card-border) !important;
        box-sizing: border-box !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:last-child {
        border-bottom: none !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details span.dtr-title {
        font-weight: 700 !important;
        font-size: 0.78rem !important;
        color: var(--text-secondary) !important;
        width: 110px !important;
        min-width: 110px !important;
        flex-shrink: 0 !important;
        margin-right: 0.25rem !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details span.dtr-data {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: 0.4rem !important;
        justify-content: flex-start !important;
        flex-grow: 1 !important;
        min-width: 0 !important;
        max-width: calc(100% - 120px) !important;
        font-size: 0.8rem !important;
        color: var(--text-primary) !important;
        word-break: break-word !important;
        box-sizing: border-box !important;
    }
    /* Force Actions li and dtr-data to take 100% full width below dtr-title */
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:has(.ss-row-actions),
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:has(.child-details-template) {
        flex-direction: column !important;
        align-items: flex-start !important;
        justify-content: flex-start !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:has(.ss-row-actions) span.dtr-title,
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:has(.child-details-template) span.dtr-title {
        width: 100% !important;
        margin-bottom: 0.35rem !important;
    }
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:has(.ss-row-actions) span.dtr-data,
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li:has(.child-details-template) span.dtr-data,
    table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details span.dtr-data.has-expanded-template {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        width: 100% !important;
        flex-basis: 100% !important;
        max-width: 100% !important;
        justify-content: flex-start !important;
        margin-top: 0.25rem !important;
        box-sizing: border-box !important;
    }
    /* Force the batch details breakdown template to span 100% full width */
    table.dataTable#shopStockTable .child-details-template,
    table.dataTable#shopStockTable tr.child .child-details-template,
    #shopStockTable .child-details-template {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        flex-basis: 100% !important;
        flex: 1 0 100% !important;
        margin-top: 0.6rem !important;
        clear: both !important;
        box-sizing: border-box !important;
        display: block;
        text-align: left !important;
        white-space: normal !important;
    }
    table.dataTable#shopStockTable .child-details-template > div,
    table.dataTable#shopStockTable tr.child .child-details-template > div {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }

    /* ── Smart Mobile & Desktop Stock Batches Panel ── */
    .ss-batch-panel {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: .75rem;
        margin: .35rem 0;
        text-align: left !important;
        box-sizing: border-box;
        overflow: hidden;
    }
    .ss-batch-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-bottom: .65rem;
        padding-bottom: .5rem;
        border-bottom: 1px solid #e2e8f0;
    }
    .ss-batch-panel-title {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        font-size: .78rem;
        font-weight: 700;
        color: #005691;
    }
    .ss-batch-count-pill {
        display: inline-flex;
        align-items: center;
        padding: .12rem .5rem;
        border-radius: 999px;
        background: rgba(0, 119, 182, .1);
        color: #005691;
        font-size: .66rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .ss-batch-cards {
        display: flex;
        flex-direction: column;
        gap: .65rem;
    }
    .ss-batch-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .04);
        text-align: left !important;
    }
    .ss-batch-card.is-empty {
        opacity: .85;
    }
    .ss-batch-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .45rem;
        flex-wrap: wrap;
        padding: .6rem .75rem;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
    }
    .ss-batch-id-wrap {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        flex-wrap: wrap;
    }
    .ss-batch-id {
        font-size: .8rem;
        font-weight: 800;
        color: #0077b6;
    }
    .ss-batch-type {
        display: inline-flex;
        align-items: center;
        padding: .12rem .45rem;
        border-radius: 6px;
        font-size: .63rem;
        font-weight: 700;
    }
    .ss-batch-type.is-admin {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .ss-batch-type.is-owner {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .ss-batch-date {
        font-size: .69rem;
        color: #64748b;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        white-space: nowrap;
    }
    .ss-batch-qty-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        border-bottom: 1px solid #f1f5f9;
        background: #fafbfc;
    }
    .ss-batch-qty-box {
        padding: .5rem .4rem;
        text-align: center;
        border-right: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .1rem;
    }
    .ss-batch-qty-box:last-child {
        border-right: none;
    }
    .ss-batch-qty-lbl {
        font-size: .6rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
    }
    .ss-batch-qty-val {
        font-size: .88rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .ss-batch-soldout {
        display: inline-flex;
        padding: .1rem .4rem;
        border-radius: 5px;
        background: #fee2e2;
        color: #dc2626;
        font-size: .64rem;
        font-weight: 700;
    }
    .ss-batch-price-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: .45rem;
        padding: .55rem .75rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .ss-batch-price-grid.is-single {
        grid-template-columns: 1fr;
    }
    .ss-batch-price-box {
        padding: .42rem .55rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .ss-batch-price-box.is-selling {
        background: #f0fdf4;
        border-color: #bbf7d0;
    }
    .ss-batch-price-lbl {
        font-size: .6rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
    }
    .ss-batch-price-val {
        font-size: .78rem;
        font-weight: 700;
        color: #0f172a;
        margin-top: .08rem;
        word-break: break-word;
    }
    .ss-batch-price-box.is-selling .ss-batch-price-val {
        color: #15803d;
    }
    .ss-batch-card-foot {
        padding: .55rem .75rem;
        background: #ffffff;
    }
    .ss-batch-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .4rem;
    }
    .ss-batch-comp-toggle {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        margin-left: auto;
        font-size: .7rem;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
    }
    .ss-batch-comp-toggle .form-check-input {
        cursor: pointer;
        width: 28px;
        height: 15px;
        margin-top: 0;
    }
    .hover-lift {
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .hover-lift:hover {
        transform: translateY(-1.5px) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12) !important;
    }

    /* Modern Premium Action Buttons */
    .btn-action-custom {
        font-size: 0.82rem !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.45rem !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        position: relative !important;
        overflow: hidden !important;
        backdrop-filter: blur(8px) !important;
        border: 1px solid transparent !important;
        text-decoration: none !important;
    }
    .btn-action-custom i {
        font-size: 0.95rem !important;
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .btn-action-custom:hover i {
        transform: scale(1.18) rotate(-4deg) !important;
    }

    .btn-action-success {
        background: rgba(16, 185, 129, 0.08) !important;
        color: #10b981 !important;
        border-color: rgba(16, 185, 129, 0.25) !important;
    }
    .btn-action-success:hover {
        background: linear-gradient(135deg, #10b981, #059669) !important;
        color: #ffffff !important;
        border-color: transparent !important;
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35) !important;
        transform: translateY(-2px) scale(1.02) !important;
    }

    .btn-action-secondary {
        background: rgba(100, 116, 139, 0.08) !important;
        color: var(--text-primary) !important;
        border-color: rgba(148, 163, 184, 0.3) !important;
    }
    .btn-action-secondary:hover {
        background: linear-gradient(135deg, #475569, #334155) !important;
        color: #ffffff !important;
        border-color: transparent !important;
        box-shadow: 0 6px 18px rgba(51, 65, 85, 0.3) !important;
        transform: translateY(-2px) scale(1.02) !important;
    }
    .btn-action-secondary:hover .text-success {
        color: #a7f3d0 !important;
    }

    .btn-action-purple {
        background: rgba(139, 92, 246, 0.09) !important;
        color: #8b5cf6 !important;
        border-color: rgba(139, 92, 246, 0.25) !important;
    }
    .btn-action-purple:hover {
        background: linear-gradient(135deg, #8b5cf6, #6d28d9) !important;
        color: #ffffff !important;
        border-color: transparent !important;
        box-shadow: 0 6px 18px rgba(139, 92, 246, 0.38) !important;
        transform: translateY(-2px) scale(1.02) !important;
    }

    .btn-action-emerald {
        background: linear-gradient(135deg, #10b981, #059669) !important;
        color: #ffffff !important;
        border-color: transparent !important;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.22) !important;
    }
    .btn-action-emerald:hover {
        background: linear-gradient(135deg, #059669, #047857) !important;
        color: #ffffff !important;
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.38) !important;
        transform: translateY(-2px) scale(1.02) !important;
    }

    .btn-action-blue {
        background: linear-gradient(135deg, #0284c7, #0369a1) !important;
        color: #ffffff !important;
        border-color: transparent !important;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.22) !important;
    }
    .btn-action-blue:hover {
        background: linear-gradient(135deg, #0369a1, #075985) !important;
        color: #ffffff !important;
        box-shadow: 0 6px 18px rgba(2, 132, 199, 0.38) !important;
        transform: translateY(-2px) scale(1.02) !important;
    }
    .stat-card.premium-stat-card .stat-value {
        font-size: clamp(0.70rem, 0.80vw, 0.85rem);
        font-weight: 800;
        line-height: 1.2;
        white-space: nowrap !important;
        overflow: visible !important;
        text-overflow: clip !important;
        letter-spacing: -0.2px;
    }
    /* ══════════════════════════════════════════════
       SHOP INVENTORY TOP SECTION — Executive UI
       ══════════════════════════════════════════════ */
    .ss-hero {
        background: linear-gradient(135deg, #0077b6 0%, #005691 60%, #003a6c 100%);
        border-radius: 14px;
        padding: 1rem 1.35rem;
        color: #ffffff;
        box-shadow: 0 4px 18px rgba(0, 86, 145, .18);
        margin-bottom: 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .ss-hero-left {
        flex: 1;
        min-width: 220px;
    }
    .ss-hero-title-row {
        display: flex;
        align-items: center;
        gap: .55rem;
        flex-wrap: wrap;
    }
    .ss-hero-title {
        font-size: 1.08rem;
        font-weight: 700;
        margin: 0;
        letter-spacing: -.01em;
        line-height: 1.25;
        color: #ffffff;
    }
    .ss-hero-pill {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        padding: .16rem .58rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, .14);
        border: 1px solid rgba(255, 255, 255, .2);
        color: #ffffff;
        font-size: .64rem;
        font-weight: 600;
        letter-spacing: .02em;
    }
    .ss-hero-sub {
        font-size: .76rem;
        color: rgba(255, 255, 255, .8);
        margin: .22rem 0 0;
        line-height: 1.35;
    }
    .ss-hero-alerts {
        display: flex;
        align-items: center;
        gap: .45rem;
        flex-wrap: wrap;
        margin-top: .55rem;
    }
    .ss-hero-alert-pill {
        display: inline-flex;
        align-items: center;
        gap: .32rem;
        padding: .18rem .58rem;
        border-radius: 999px;
        background: rgba(245, 158, 11, .22);
        border: 1px solid rgba(253, 224, 71, .38);
        color: #fef08a;
        font-size: .69rem;
        font-weight: 600;
    }
    .ss-hero-actions {
        display: flex;
        align-items: center;
        gap: .45rem;
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    .ss-hero-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .38rem;
        padding: .44rem .82rem;
        border-radius: 9px;
        font-size: .77rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all .15s ease;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .ss-hero-btn-glass {
        background: rgba(255, 255, 255, .13);
        border-color: rgba(255, 255, 255, .22);
        color: #ffffff;
    }
    .ss-hero-btn-glass:hover {
        background: rgba(255, 255, 255, .24);
        color: #ffffff;
        transform: translateY(-1px);
    }
    .ss-hero-btn-primary {
        background: #ffffff;
        color: #005691;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(0, 0, 0, .14);
    }
    .ss-hero-btn-primary:hover {
        background: #f0f9ff;
        color: #003a6c;
        transform: translateY(-1px);
    }
    .ss-hero-btn-emerald {
        background: rgba(16, 185, 129, .24);
        border-color: rgba(110, 231, 183, .4);
        color: #d1fae5;
    }
    .ss-hero-btn-emerald:hover {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* ── Price Alert Callout ── */
    .ss-price-banner {
        background: #ffffff;
        border: 1px solid #fde68a;
        border-left: 4px solid #d97706;
        border-radius: 12px;
        padding: .85rem 1.1rem;
        box-shadow: 0 2px 10px rgba(217, 119, 6, .06);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .85rem;
        flex-wrap: wrap;
        margin-bottom: 1.15rem;
    }
    .ss-price-banner-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #fef3c7;
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    /* ── Executive 6-Card KPI Grid (3x2 desktop, 2x3 mobile) ── */
    .ss-kpi-card {
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 13px;
        padding: .85rem 1rem;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .035);
        display: flex;
        align-items: center;
        gap: .75rem;
        height: 100%;
        overflow: hidden;
        transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
    }
    .ss-kpi-card:hover {
        border-color: rgba(0, 119, 182, .28);
        box-shadow: 0 6px 16px rgba(15, 23, 42, .06);
        transform: translateY(-1px);
    }
    .ss-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .ss-kpi-body {
        flex: 1;
        min-width: 0;
    }
    .ss-kpi-label {
        font-size: .65rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
        margin: 0;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ss-kpi-val {
        font-size: clamp(.84rem, 1.35vw, 1.02rem);
        font-weight: 800;
        color: var(--text-primary);
        line-height: 1.2;
        margin-top: .12rem;
        letter-spacing: -.01em;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    .ss-kpi-sub {
        font-size: .68rem;
        color: #64748b;
        margin-top: .08rem;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* ── Filter Bar Card ── */
    .ss-filter-card {
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
        margin-bottom: 1.15rem;
    }
    .ss-filter-body {
        padding: .95rem 1.15rem;
    }
    .ss-filter-label {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        font-size: .72rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: .32rem;
    }
    .ss-filter-label i {
        color: #0077b6;
    }

    @media (max-width: 767.98px) {
        .ss-hero {
            padding: .9rem 1rem;
        }
        .ss-hero-actions {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: .45rem;
        }
        .ss-hero-btn {
            width: 100%;
            padding: .45rem .6rem;
            font-size: .75rem;
        }
        .ss-hero-btn-primary {
            grid-column: 1 / -1;
        }
        .ss-kpi-card {
            padding: .7rem .75rem;
            gap: .55rem;
        }
        .ss-kpi-icon {
            width: 34px;
            height: 34px;
            font-size: .92rem;
            border-radius: 8px;
        }
        .ss-kpi-val {
            font-size: .82rem;
        }
        .ss-kpi-label {
            font-size: .6rem;
        }
        .ss-kpi-sub {
            font-size: .63rem;
        }
        .ss-filter-body {
            padding: .85rem .9rem;
        }
        #shopStockTable_wrapper,
        #shopStockTable_wrapper .row > div {
            overflow-x: hidden !important;
            max-width: 100% !important;
        }
        table.table#shopStockTable,
        #shopStockTable.table,
        #shopStockTable {
            min-width: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            table-layout: fixed !important;
        }
        table.dataTable#shopStockTable > tbody > tr.child td.child {
            padding: 0.55rem 0.2rem !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details {
            width: 100% !important;
            max-width: 100% !important;
        }
        #shopStockTable th.iter-col,
        #shopStockTable td.iter-col {
            width: 56px !important;
            padding-left: 1.75rem !important;
            padding-right: 0.35rem !important;
        }
        #shopStockTable td.product-col,
        #shopStockTable th.product-col {
            min-width: 0 !important;
            width: auto !important;
            white-space: normal !important;
            word-break: break-word !important;
            overflow-wrap: break-word !important;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }
        #shopStockTable td.product-col .d-flex {
            min-width: 0;
            max-width: 100%;
        }
        #shopStockTable td.product-col .d-flex > div:last-child {
            min-width: 0;
            flex: 1;
        }
        table.dataTable#shopStockTable > tbody > tr.child ul.dtr-details > li[data-dtr-index="0"] {
            display: none !important;
        }
        .ss-batch-panel {
            padding: .55rem !important;
        }
        .ss-batch-card-head {
            padding: .5rem .65rem !important;
        }
        .ss-batch-price-grid {
            padding: .5rem .65rem !important;
            gap: .4rem !important;
        }
        .ss-batch-price-val {
            font-size: .74rem !important;
        }
        .ss-batch-card-foot {
            padding: .5rem .65rem !important;
        }
    }
    @media (max-width: 374.98px) {
        .ss-batch-price-grid {
            grid-template-columns: 1fr !important;
        }
    }
</style>
{{-- ── Executive Header Banner ── --}}
@php
    $isOwnerUser = auth()->user()->isOwner();
    $isShopAdminUser = auth()->user()->isShopAdmin();
@endphp
<div class="ss-hero">
    <div class="ss-hero-left">
        <div class="ss-hero-title-row">
            <h1 class="ss-hero-title">Shop Inventory</h1>
            <span class="ss-hero-pill">
                <i class="bi bi-shop"></i>
                {{ $isOwnerUser ? 'All Retail Branches' : (auth()->user()->shop?->shop_name ?? 'My Branch') }}
            </span>
        </div>
        <p class="ss-hero-sub">Available products, live stock valuation, and batch tracking across retail shops.</p>

        @if($lowStockItems > 0 || (isset($pendingPriceItemsCount) && $pendingPriceItemsCount > 0))
        <div class="ss-hero-alerts">
            @if($lowStockItems > 0)
            <span class="ss-hero-alert-pill">
                <i class="bi bi-exclamation-triangle-fill"></i> {{ $lowStockItems }} low stock
            </span>
            @endif
            @if(isset($pendingPriceItemsCount) && $pendingPriceItemsCount > 0)
            <span class="ss-hero-alert-pill" title="Main Store selling price changed affecting shop stock buying price">
                <i class="bi bi-exclamation-circle-fill"></i> {{ $pendingPriceItemsCount }} price update{{ $pendingPriceItemsCount > 1 ? 's' : '' }} required
            </span>
            @endif
        </div>
        @endif
    </div>

    @if($isOwnerUser || $isShopAdminUser)
    <div class="ss-hero-actions">
        <a href="{{ route('shop-stock.export-available', request()->only('shop_id')) }}" class="ss-hero-btn ss-hero-btn-glass" title="Export available stock to Excel">
            <i class="bi bi-download"></i>
            <span>Download Stock</span>
        </a>
        <button type="button" class="ss-hero-btn ss-hero-btn-glass" data-bs-toggle="modal" data-bs-target="#uploadShopStockModal" title="Import stock via Excel">
            <i class="bi bi-file-earmark-excel"></i>
            <span>Upload Stock</span>
        </button>
        <button type="button" class="ss-hero-btn ss-hero-btn-glass" data-bs-toggle="modal" data-bs-target="#categoryComponentsModal" title="Manage category components">
            <i class="bi bi-sliders"></i>
            <span>Components</span>
        </button>

        @if($isShopAdminUser)
            @if(auth()->user()->allow_stock_addition)
            <button type="button" class="ss-hero-btn ss-hero-btn-emerald" data-bs-toggle="modal" data-bs-target="#addOwnerStockModal">
                <i class="bi bi-plus-lg"></i>
                <span>Owner Stock</span>
            </button>
            @endif
            <button type="button" class="ss-hero-btn ss-hero-btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminStockModal">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Admin Stock</span>
            </button>
        @endif
    </div>
    @endif
</div>

@if(isset($pendingPriceItemsCount) && $pendingPriceItemsCount > 0)
<div class="ss-price-banner alert-dismissible fade show" role="alert">
    <div class="d-flex align-items-center gap-3 min-w-0" style="flex:1;">
        <div class="ss-price-banner-icon">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <div class="min-w-0">
            <div class="fw-700 text-dark" style="font-size:.86rem;">Price Action Needed: Buying Price Updated from Main Store</div>
            <div class="text-secondary" style="font-size:.76rem; line-height:1.4;">
                Main Store updated selling prices affecting <strong>{{ $pendingPriceItemsCount }} shop stock item(s)</strong>. Affected items appear at the top of the table below for price review.
            </div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="#shopStockTable" class="btn btn-sm btn-warning text-dark fw-600 px-3" style="border-radius:8px; font-size:.76rem;">
            <i class="bi bi-arrow-down-circle-fill me-1"></i> Review {{ $pendingPriceItemsCount }} Item(s)
        </a>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="position:static; padding:.4rem;"></button>
    </div>
</div>
@endif

@if(session('import_errors'))
<div class="alert alert-danger alert-dismissible fade show mb-3 rounded-3 border-0 shadow-sm" role="alert">
    <h6 class="fw-bold mb-2" style="font-size:.86rem;"><i class="bi bi-exclamation-triangle-fill me-2"></i>Import Failed — Please fix the following errors:</h6>
    <ul class="mb-0 ps-3 small" style="max-height: 200px; overflow-y: auto;">
        @foreach(session('import_errors') as $err)
        <li>{{ $err }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($isOwnerUser || $isShopAdminUser)
@php
    $totalStockValue = $totalStockValue ?? 0;
    $totalExpectedProfit = $totalExpectedProfit ?? 0;
    $remainingStockValue = $remainingStockValue ?? 0;
    $remainingExpectedProfit = $remainingExpectedProfit ?? 0;
    $soldStockValue = $soldStockValue ?? 0;
    $soldExpectedProfit = $soldExpectedProfit ?? 0;
    $totalQuantity = $totalQuantity ?? 0;
    $totalRemainingQty = $totalRemainingQty ?? 0;
    $totalSoldQty = $totalSoldQty ?? 0;
@endphp

{{-- ── KPI Summary Grid (3x2 Desktop, 2x3 Mobile) ── --}}
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-4">
        <div class="ss-kpi-card">
            <div class="ss-kpi-icon" style="background: rgba(0, 119, 182, .1); color: #0077b6;">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="ss-kpi-body">
                <p class="ss-kpi-label">Total Stock Value</p>
                <div class="ss-kpi-val" title="TZS {{ number_format($totalStockValue, 0) }}">TZS {{ number_format($totalStockValue, 0) }}</div>
                <div class="ss-kpi-sub">{{ number_format($totalQuantity) }} total units stocked</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4">
        <div class="ss-kpi-card">
            <div class="ss-kpi-icon" style="background: rgba(139, 92, 246, .11); color: #7c3aed;">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div class="ss-kpi-body">
                <p class="ss-kpi-label">Remaining Value</p>
                <div class="ss-kpi-val" title="TZS {{ number_format($remainingStockValue, 0) }}">TZS {{ number_format($remainingStockValue, 0) }}</div>
                <div class="ss-kpi-sub">{{ number_format($totalRemainingQty) }} units in stock</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4">
        <div class="ss-kpi-card">
            <div class="ss-kpi-icon" style="background: rgba(239, 68, 68, .1); color: #dc2626;">
                <i class="bi bi-cart-check-fill"></i>
            </div>
            <div class="ss-kpi-body">
                <p class="ss-kpi-label">Sold Stock Value</p>
                <div class="ss-kpi-val text-danger" title="TZS {{ number_format($soldStockValue, 0) }}">TZS {{ number_format($soldStockValue, 0) }}</div>
                <div class="ss-kpi-sub">{{ number_format($totalSoldQty) }} units sold</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4">
        <div class="ss-kpi-card">
            <div class="ss-kpi-icon" style="background: rgba(16, 185, 129, .12); color: #059669;">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div class="ss-kpi-body">
                <p class="ss-kpi-label">Exp. Profit (Total Stock)</p>
                <div class="ss-kpi-val text-success" title="TZS {{ number_format($totalExpectedProfit, 0) }}">TZS {{ number_format($totalExpectedProfit, 0) }}</div>
                <div class="ss-kpi-sub">Projected full-stock margin</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4">
        <div class="ss-kpi-card">
            <div class="ss-kpi-icon" style="background: rgba(245, 158, 11, .12); color: #d97706;">
                <i class="bi bi-piggy-bank-fill"></i>
            </div>
            <div class="ss-kpi-body">
                <p class="ss-kpi-label">Exp. Profit (Remaining)</p>
                <div class="ss-kpi-val" style="color: #d97706;" title="TZS {{ number_format($remainingExpectedProfit, 0) }}">TZS {{ number_format($remainingExpectedProfit, 0) }}</div>
                <div class="ss-kpi-sub">Unrealized stock margin</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4">
        <div class="ss-kpi-card">
            <div class="ss-kpi-icon" style="background: rgba(234, 88, 12, .11); color: #ea580c;">
                <i class="bi bi-coin"></i>
            </div>
            <div class="ss-kpi-body">
                <p class="ss-kpi-label">Profit (Sold Stock)</p>
                <div class="ss-kpi-val" style="color: #ea580c;" title="TZS {{ number_format($soldExpectedProfit, 0) }}">TZS {{ number_format($soldExpectedProfit, 0) }}</div>
                <div class="ss-kpi-sub">Margin on sold units</div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- ── Filter Bar Card ── --}}
<div class="ss-filter-card">
    <div class="ss-filter-body">
        <div class="row g-2 align-items-end">
            @if($isOwnerUser)
            <div class="col-12 col-sm-6 col-md-3">
                <label for="filterShop" class="ss-filter-label">
                    <i class="bi bi-shop"></i>Filter by Shop
                </label>
                <form method="GET" action="{{ route('shop-stock.index') }}" id="shopFilterForm">
                    <select name="shop_id" id="filterShop" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Shops</option>
                        @foreach($shops as $s)
                        <option value="{{ $s->id }}" {{ $shopId == $s->id ? 'selected' : '' }}>{{ $s->shop_name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            @endif
            <div class="col-12 col-sm-6 {{ $isOwnerUser ? 'col-md-3' : 'col-md-5' }}">
                <label for="filterCategory" class="ss-filter-label">
                    <i class="bi bi-tag"></i>Filter by Category
                </label>
                <select id="filterCategory" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 {{ $isOwnerUser ? 'col-md-4' : 'col-md-5' }}">
                <label for="filterProduct" class="ss-filter-label">
                    <i class="bi bi-box-seam"></i>Filter by Product
                </label>
                <select id="filterProduct" class="form-select form-select-sm">
                    <option value="">All Products</option>
                    @foreach($items as $it)
                        <option value="{{ $it->id }}" data-category-id="{{ $it->category_id }}">{{ $it->item_name }}{{ $it->brand ? ' (' . $it->brand . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 {{ $isOwnerUser ? 'col-md-2' : 'col-md-2' }}">
                <button type="button" id="btnResetFilters" class="btn btn-sm btn-outline-custom w-100" title="Reset Filters" style="height:31px;">
                    <i class="bi bi-arrow-clockwise me-1"></i>Reset
                </button>
            </div>
        </div>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between mb-3 px-3 py-2 rounded border d-none" id="bulkActionsBar" style="background: var(--card-bg) !important; border-color: var(--card-border) !important;">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-check2-square text-accent fs-5"></i>
        <span class="fw-600 small" id="selectedCountText" style="color:var(--text-primary);">0 items selected</span>
    </div>
    <div class="d-flex gap-2 align-items-center">
        @if(auth()->user()->isOwner() || auth()->user()->isShopAdmin())
        <button type="button" class="btn btn-xs btn-accent px-3 py-1" id="bulkEnableBtn" style="font-size: .75rem;">Enable Custom Components</button>
        <button type="button" class="btn btn-xs btn-outline-warning px-3 py-1" id="bulkDisableBtn" style="font-size: .75rem;">Disable Custom Components</button>
        @endif
        <button type="button" class="btn btn-xs btn-outline-danger px-3 py-1" id="bulkDeleteBtn" style="font-size: .75rem;">
            <i class="bi bi-trash me-1"></i> Delete Selected
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 ss-table-card">
    <div class="card-body p-2 p-md-3">
        <table class="table table-hover align-middle w-100 dt-mobile-table dt-has-checkbox" id="shopStockTable">
            <thead>
                <tr>
                    <th data-priority="1000" class="min-tablet-l no-sort text-center check-col"><input type="checkbox" id="checkAllStocks" style="cursor:pointer;"></th>
                    <th data-priority="1" class="all iter-col text-center">#</th>
                    <th data-priority="11" class="min-tablet-l shop-col">Shop</th>
                    <th data-priority="1" class="all product-col primary-col">Product Details</th>
                    <th data-priority="6" class="min-tablet-l cat-col">Category</th>
                    <th data-priority="8" class="min-tablet-l qty-col text-center">Initial Qty</th>
                    <th data-priority="3" class="min-tablet-l qty-col text-center">Remaining Qty</th>
                    <th data-priority="10" class="min-tablet-l alert-col text-center">Alert Threshold</th>
                    @if(auth()->user()->isOwner() || auth()->user()->isShopAdmin())
                    <th data-priority="5" class="min-tablet-l price-col text-end">Buying Price</th>
                    @endif
                    <th data-priority="4" class="min-tablet-l price-col text-end">Selling Price</th>
                    <th data-priority="2" class="min-tablet-l no-sort text-end actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
</div>

<!-- Approve Price Modal -->
<div class="modal fade" id="approvePriceModal" tabindex="-1" aria-labelledby="approvePriceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="approvePriceModalLabel"><i class="bi bi-check-circle-fill text-success me-2"></i>Approve Price Change</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="approvePriceForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <p class="mb-3 text-secondary" style="font-size:0.88rem;" id="modalInstructions">
                        Assign a new selling price for <strong id="modalItemName" class="text-white"></strong>.
                        The owner proposed TZS <span id="modalProposedPrice" class="fw-bold text-success"></span>.
                    </p>
                    <div class="mb-3">
                        <label for="modalSellingPrice" class="form-label" style="font-size:0.8rem;">Selling Price (TZS)</label>
                        <input type="text" class="form-control" id="modalSellingPrice" required autocomplete="off">
                        <input type="hidden" id="modalSellingPriceHidden" name="selling_price">
                        <div id="approveModalPriceWarning" class="text-danger small mt-1" style="display: none;"><i class="bi bi-exclamation-triangle-fill me-1"></i> Selling price is less than buying price!</div>
                        <div id="modalBuyingPriceHelp" class="form-text text-muted" style="font-size:0.75rem;"></div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">Save & Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Transfer Admin Stock to Owner Stock Modal -->
<div class="modal fade" id="transferToOwnerModal" tabindex="-1" aria-labelledby="transferToOwnerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="transferToOwnerModalLabel">
                    <i class="bi bi-arrow-left-right text-warning me-2"></i>Transfer to Owner Stock
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="transferToOwnerForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <div class="p-3 rounded mb-3" style="background:var(--input-bg); border:1px solid var(--input-border);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small">Product:</span>
                            <strong id="transferItemName" class="text-white text-end"></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small">Batch ID:</span>
                            <span id="transferBatchId" class="badge bg-secondary"></span>
                        </div>
                        <hr class="my-2" style="border-color:var(--card-border);">
                        <div class="row g-2 text-center" style="font-size:0.82rem;">
                            <div class="col-4">
                                <span class="text-muted d-block small">Initial Qty</span>
                                <strong id="transferInitialQty" class="fs-6">0</strong>
                            </div>
                            <div class="col-4">
                                <span class="text-muted d-block small">Sold Qty</span>
                                <strong id="transferSoldQty" class="fs-6 text-info">0</strong>
                            </div>
                            <div class="col-4">
                                <span class="text-muted d-block small">To Transfer</span>
                                <strong id="transferRemainingQty" class="fs-6 text-success">0</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Explanatory notice depending on full or partial transfer -->
                    <div id="transferScenarioAlert" class="alert py-2 px-3 small mb-3"></div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="transferBuyingPriceDisplay" class="form-label small fw-600 mb-1">Buying Price (TZS)</label>
                            <input type="text" class="form-control form-control-sm" id="transferBuyingPriceDisplay" required autocomplete="off">
                            <input type="hidden" id="transferBuyingPrice" name="buying_price">
                        </div>
                        <div class="col-6">
                            <label for="transferSellingPriceDisplay" class="form-label small fw-600 mb-1">Selling Price (TZS)</label>
                            <input type="text" class="form-control form-control-sm" id="transferSellingPriceDisplay" required autocomplete="off">
                            <input type="hidden" id="transferSellingPrice" name="selling_price">
                        </div>
                    </div>
                    <div id="transferPriceWarning" class="text-danger small mt-1" style="display:none;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Selling price cannot be less than buying price!
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark fw-bold" id="confirmTransferBtn">
                        <i class="bi bi-arrow-left-right me-1"></i>Confirm Transfer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if(auth()->user()->isShopAdmin())
<style>
    .product-block {
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        border-left: 4px solid var(--accent, #e3b341) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    .product-block:hover {
        border-color: rgba(227, 179, 65, 0.3) !important;
        border-left-color: var(--accent, #e3b341) !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        background: rgba(255, 255, 255, 0.035) !important;
    }
    .bg-accent-subtle {
        background: rgba(227, 179, 65, 0.12) !important;
        border: 1px solid rgba(227, 179, 65, 0.25) !important;
    }
    .input-group-text-custom {
        background: rgba(255, 255, 255, 0.03) !important;
        border-color: var(--card-border) !important;
        color: var(--text-secondary) !important;
    }
</style>
<!-- Add Admin Stock Modal -->
<div class="modal fade" id="addAdminStockModal" tabindex="-1" aria-labelledby="addAdminStockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="addAdminStockModalLabel"><i class="bi bi-plus-circle text-accent me-2"></i>Add Admin Stock</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('shop-stock.store-admin-stock') }}" method="POST">
                @csrf
                <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                    <div id="adminStockProductsContainer">
                        <!-- Product block 0 -->
                        <div class="product-block border rounded p-3 mb-3" data-index="0" style="background: rgba(255, 255, 255, 0.02); border-color: var(--card-border) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: rgba(255, 255, 255, 0.08) !important;">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-primary fw-700 me-2 px-2.5 py-1.5 product-title fw-bold text-white" style="font-size: 0.75rem;">Product #1</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input create-new-product-toggle" type="checkbox" name="products[0][create_new_product]" value="1" id="createNewProductToggle_0" style="cursor: pointer;">
                                        <label class="form-check-label small fw-600 text-muted mb-0" for="createNewProductToggle_0" style="cursor: pointer; font-size: 0.75rem;">New Product instead</label>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-remove-product d-none" style="padding: 2px 8px !important; border-radius: 4px;"><i class="bi bi-trash3 me-1"></i> Remove</button>
                                </div>
                            </div>

                            <div class="row g-3 align-items-end mb-2">
                                <div class="col-md-12">
                                    <div class="existing-product-group">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Select Product *</label>
                                        <select name="products[0][item_id]" class="form-select form-select-sm item-id-select" required>
                                            <option value="">-- Choose Product --</option>
                                            @foreach($items as $item)
                                            <option value="{{ $item->id }}"
                                                    data-admin-buying="{{ $item->shopStocks->where('is_admin_stock', true)->last()?->buying_price ?? '' }}"
                                                    data-admin-selling="{{ $item->shopStocks->where('is_admin_stock', true)->last()?->selling_price ?? '' }}"
                                                    data-owner-buying="{{ $item->shopStocks->where('is_admin_stock', false)->last()?->buying_price ?? '' }}"
                                                    data-owner-selling="{{ $item->shopStocks->where('is_admin_stock', false)->last()?->selling_price ?? '' }}"
                                                    data-main-selling="{{ $item->mainStocks->last()?->selling_price ?? '' }}"
                                                    data-unit-id="{{ $item->unit_id }}"
                                                    data-unit-symbol="{{ $item->unit_symbol }}"
                                            >{{ $item->item_name }} ({{ $item->brand }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="new-product-group" style="display: none;">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Product Name *</label>
                                        <input type="text" name="products[0][new_item_name]" class="form-control form-control-sm new-item-name-input" placeholder="e.g. Wireless Keyboard K120">
                                    </div>
                                </div>
                            </div>

                            <div class="new-product-group border rounded p-3 mb-2" style="display: none; background: rgba(255, 255, 255, 0.01); border-color: var(--card-border) !important;">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label mb-0" style="font-size:0.8rem;">Category *</label>
                                            <div class="form-check form-switch mb-0" style="padding-left: 2.2em;">
                                                <input class="form-check-input create-new-category-toggle" type="checkbox" name="products[0][create_new_category]" value="1" id="createNewCategoryToggle_0" style="cursor: pointer;">
                                                <label class="form-check-label text-muted" for="createNewCategoryToggle_0" style="cursor: pointer; font-size:0.65rem;">New Category</label>
                                            </div>
                                        </div>
                                        <div class="existing-category-group">
                                            <select name="products[0][category_id]" class="form-select form-select-sm category-id-select">
                                                <option value="">-- Choose Category --</option>
                                                @foreach($categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="new-category-group" style="display: none;">
                                            <input type="text" name="products[0][new_category_name]" class="form-control form-control-sm new-category-name-input" placeholder="e.g. Gaming Gear">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Unit *</label>
                                        <select name="products[0][unit_id]" class="form-select form-select-sm new-unit-id-select" disabled>
                                            <option value="">-- Choose Unit --</option>
                                            @foreach($units as $u)
                                            <option value="{{ $u->id }}" data-symbol="{{ $u->symbol }}" {{ $u->is_default ? 'selected' : '' }}>{{ $u->name }} ({{ $u->symbol }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Brand</label>
                                        <input type="text" name="products[0][brand]" class="form-control form-control-sm brand-input" placeholder="e.g. Logitech">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Model</label>
                                        <input type="text" name="products[0][model]" class="form-control form-control-sm model-input" placeholder="e.g. K120">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Specification</label>
                                        <input type="text" name="products[0][specification]" class="form-control form-control-sm specification-input" placeholder="e.g. USB connection">
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label mb-1" style="font-size:0.8rem;">Quantity *</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text input-group-text-custom"><i class="bi bi-hash"></i></span>
                                        <input type="text" class="form-control quantity-display-input" required autocomplete="off" placeholder="e.g. 10">
                                        <span class="input-group-text unit-symbol-display" style="min-width: 48px; justify-content: center; font-weight: 600; font-size: 0.78rem; background: var(--input-bg, #21262d); color: var(--text-secondary, #8b949e);">pc</span>
                                    </div>
                                    <input type="hidden" name="products[0][quantity]" class="quantity-hidden-input">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label mb-1" style="font-size:0.8rem;">Buying Price (TZS) *</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text input-group-text-custom">TZS</span>
                                        <input type="text" class="form-control buying-price-display-input" required autocomplete="off" placeholder="e.g. 1,000">
                                    </div>
                                    <input type="hidden" name="products[0][buying_price]" class="buying-price-hidden-input">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label mb-1" style="font-size:0.8rem;">Selling Price (TZS) *</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text input-group-text-custom">TZS</span>
                                        <input type="text" class="form-control selling-price-display-input" required autocomplete="off" placeholder="e.g. 1,500">
                                    </div>
                                    <input type="hidden" name="products[0][selling_price]" class="selling-price-hidden-input">
                                    <div class="text-danger small mt-1 price-warning" style="display: none;"><i class="bi bi-exclamation-triangle-fill me-1"></i> Selling price is less than buying price!</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-600" id="btnAddProduct">
                            <i class="bi bi-plus-circle me-1"></i> Add Another Product
                        </button>
                    </div>

                    <div class="mb-3 border-top pt-3" style="border-color: var(--card-border) !important;">
                        <label for="date_received" class="form-label" style="font-size:0.8rem;">Date Received *</label>
                        <input type="date" name="date_received" id="date_received" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-accent">Add Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->isShopAdmin() && auth()->user()->allow_stock_addition)
<style>
    .product-block-owner {
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        border-left: 4px solid var(--success, #198754) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    .product-block-owner:hover {
        border-color: rgba(25, 135, 84, 0.3) !important;
        border-left-color: var(--success, #198754) !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        background: rgba(255, 255, 255, 0.035) !important;
    }
</style>
<div class="modal fade" id="addOwnerStockModal" tabindex="-1" aria-labelledby="addOwnerStockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="addOwnerStockModalLabel"><i class="bi bi-plus-circle text-success me-2"></i>Add Owner Stock</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('shop-stock.store-owner-stock') }}" method="POST">
                @csrf
                <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                    <div id="ownerStockProductsContainer">
                        <!-- Product block 0 -->
                        <div class="product-block-owner border rounded p-3 mb-3" data-index="0" style="background: rgba(255, 255, 255, 0.02); border-color: var(--card-border) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: rgba(255, 255, 255, 0.08) !important;">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-success fw-700 me-2 px-2.5 py-1.5 product-title fw-bold text-white" style="font-size: 0.75rem;">Product #1</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input owner-create-new-product-toggle" type="checkbox" name="products[0][create_new_product]" value="1" id="ownerCreateNewProductToggle_0" style="cursor: pointer;">
                                        <label class="form-check-label small fw-600 text-muted mb-0" for="ownerCreateNewProductToggle_0" style="cursor: pointer; font-size: 0.75rem;">New Product instead</label>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-remove-owner-product d-none" style="padding: 2px 8px !important; border-radius: 4px;"><i class="bi bi-trash3 me-1"></i> Remove</button>
                                </div>
                            </div>

                            <div class="row g-3 align-items-end mb-2">
                                <div class="col-md-12">
                                    <div class="owner-existing-product-group">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Select Product *</label>
                                        <select name="products[0][item_id]" class="form-select form-select-sm owner-item-id-select" required>
                                            <option value="">-- Choose Product --</option>
                                            @foreach($items as $item)
                                            <option value="{{ $item->id }}"
                                                    data-admin-buying="{{ $item->shopStocks->where('is_admin_stock', true)->last()?->buying_price ?? '' }}"
                                                    data-admin-selling="{{ $item->shopStocks->where('is_admin_stock', true)->last()?->selling_price ?? '' }}"
                                                    data-owner-buying="{{ $item->shopStocks->where('is_admin_stock', false)->last()?->buying_price ?? '' }}"
                                                    data-owner-selling="{{ $item->shopStocks->where('is_admin_stock', false)->last()?->selling_price ?? '' }}"
                                                    data-main-selling="{{ $item->mainStocks->last()?->selling_price ?? '' }}"
                                                    data-unit-id="{{ $item->unit_id }}"
                                                    data-unit-symbol="{{ $item->unit_symbol }}"
                                            >{{ $item->item_name }} ({{ $item->brand }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="owner-new-product-group" style="display: none;">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Product Name *</label>
                                        <input type="text" name="products[0][new_item_name]" class="form-control form-control-sm owner-new-item-name-input" placeholder="e.g. Wireless Keyboard K120">
                                    </div>
                                </div>
                            </div>

                            <div class="owner-new-product-group border rounded p-3 mb-2" style="display: none; background: rgba(255, 255, 255, 0.01); border-color: var(--card-border) !important;">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label mb-0" style="font-size:0.8rem;">Category *</label>
                                            <div class="form-check form-switch mb-0" style="padding-left: 2.2em;">
                                                <input class="form-check-input owner-create-new-category-toggle" type="checkbox" name="products[0][create_new_category]" value="1" id="ownerCreateNewCategoryToggle_0" style="cursor: pointer;">
                                                <label class="form-check-label text-muted" for="ownerCreateNewCategoryToggle_0" style="cursor: pointer; font-size:0.65rem;">New Category</label>
                                            </div>
                                        </div>
                                        <div class="owner-existing-category-group">
                                            <select name="products[0][category_id]" class="form-select form-select-sm owner-category-id-select">
                                                <option value="">-- Choose Category --</option>
                                                @foreach($categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="owner-new-category-group" style="display: none;">
                                            <input type="text" name="products[0][new_category_name]" class="form-control form-control-sm owner-new-category-name-input" placeholder="e.g. Gaming Gear">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Unit *</label>
                                        <select name="products[0][unit_id]" class="form-select form-select-sm owner-new-unit-id-select" disabled>
                                            <option value="">-- Choose Unit --</option>
                                            @foreach($units as $u)
                                            <option value="{{ $u->id }}" data-symbol="{{ $u->symbol }}" {{ $u->is_default ? 'selected' : '' }}>{{ $u->name }} ({{ $u->symbol }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Brand</label>
                                        <input type="text" name="products[0][brand]" class="form-control form-control-sm owner-brand-input" placeholder="e.g. Logitech">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Model</label>
                                        <input type="text" name="products[0][model]" class="form-control form-control-sm owner-model-input" placeholder="e.g. K120">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label mb-1" style="font-size:0.8rem;">Specification</label>
                                        <input type="text" name="products[0][specification]" class="form-control form-control-sm owner-specification-input" placeholder="e.g. USB connection">
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label mb-1" style="font-size:0.8rem;">Quantity *</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text input-group-text-custom"><i class="bi bi-hash"></i></span>
                                        <input type="text" class="form-control owner-quantity-display-input" required autocomplete="off" placeholder="e.g. 10">
                                        <span class="input-group-text owner-unit-symbol-display" style="min-width: 48px; justify-content: center; font-weight: 600; font-size: 0.78rem; background: var(--input-bg, #21262d); color: var(--text-secondary, #8b949e);">pc</span>
                                    </div>
                                    <input type="hidden" name="products[0][quantity]" class="owner-quantity-hidden-input">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label mb-1" style="font-size:0.8rem;">Buying Price (TZS) *</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text input-group-text-custom">TZS</span>
                                        <input type="text" class="form-control owner-buying-price-display-input" required autocomplete="off" placeholder="e.g. 1,000">
                                    </div>
                                    <input type="hidden" name="products[0][buying_price]" class="owner-buying-price-hidden-input">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label mb-1" style="font-size:0.8rem;">Selling Price (TZS) *</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text input-group-text-custom">TZS</span>
                                        <input type="text" class="form-control owner-selling-price-display-input" required autocomplete="off" placeholder="e.g. 1,500">
                                    </div>
                                    <input type="hidden" name="products[0][selling_price]" class="owner-selling-price-hidden-input">
                                    <div class="text-danger small mt-1 owner-price-warning" style="display: none;"><i class="bi bi-exclamation-triangle-fill me-1"></i> Selling price is less than buying price!</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-600" id="btnOwnerAddProduct">
                            <i class="bi bi-plus-circle me-1"></i> Add Another Product
                        </button>
                    </div>

                    <div class="mb-3 border-top pt-3" style="border-color: var(--card-border) !important;">
                        <label for="owner_date_received" class="form-label" style="font-size:0.8rem;">Date Received *</label>
                        <input type="date" name="date_received" id="owner_date_received" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">Add Owner Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->isOwner() || auth()->user()->isShopAdmin())
<!-- Category Components Bulk Manage Modal -->
<div class="modal fade" id="categoryComponentsModal" tabindex="-1" aria-labelledby="categoryComponentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header border-bottom py-3" style="border-color:var(--card-border) !important;">
                <h6 class="modal-title fw-700 mb-0" id="categoryComponentsModalLabel" style="color:var(--text-primary);">
                    <i class="bi bi-sliders text-accent me-2"></i>Enable / Disable Components by Category
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: var(--btn-close-filter, none);"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-muted mb-3">
                    Batch enable or disable selling with custom components (RAM, Storage, GPU, etc.) for all stock items belonging to a selected category (e.g. Desktop, Laptop, Monitor).
                </p>
                <div class="mb-3">
                    <label for="categoryToggleSelect" class="form-label fw-600 small">Target Category *</label>
                    <select id="categoryToggleSelect" class="form-select form-select-sm" required>
                        <option value="">-- Select Category (Desktop, Laptop, Monitor, etc.) --</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->category_name }}</option>
                        @endforeach
                    </select>
                </div>
                @if(auth()->user()->isOwner())
                <input type="hidden" id="categoryToggleShopId" value="{{ $shopId ?? '' }}">
                @endif
            </div>
            <div class="modal-footer border-top py-2.5 d-flex justify-content-between" style="border-color:var(--card-border) !important;">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-warning fw-600 px-3" id="btnDisableCategoryComp">
                        <i class="bi bi-toggle-off me-1"></i> Disable for Category
                    </button>
                    <button type="button" class="btn btn-sm btn-accent fw-600 px-3" id="btnEnableCategoryComp">
                        <i class="bi bi-toggle-on me-1"></i> Enable for Category
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Shop Stock Modal -->
<div class="modal fade" id="uploadShopStockModal" tabindex="-1" aria-labelledby="uploadShopStockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="uploadShopStockModalLabel"><i class="bi bi-file-earmark-excel text-accent me-2"></i>Upload Shop Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: var(--btn-close-filter, none);"></button>
            </div>
            <form action="{{ route('shop-stock.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    @if(auth()->user()->isOwner())
                    <div class="mb-3">
                        <label for="import_shop_id" class="form-label" style="font-size:0.8rem;">Target Retail Shop *</label>
                        <select name="shop_id" id="import_shop_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Retail Shop --</option>
                            @foreach($shops as $s)
                            <option value="{{ $s->id }}" {{ $shopId == $s->id ? 'selected' : '' }}>{{ $s->shop_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    @if(auth()->user()->isShopAdmin() && auth()->user()->allow_stock_addition)
                    <div class="mb-3">
                        <label for="import_stock_type" class="form-label" style="font-size:0.8rem;">Stock Type *</label>
                        <select name="stock_type" id="import_stock_type" class="form-select form-select-sm" required>
                            <option value="admin">Admin Stock</option>
                            <option value="owner">Owner Stock</option>
                        </select>
                    </div>
                    @endif

                    <div class="mb-4 text-center py-3 border border-dashed rounded bg-light" style="border-style: dashed !important; border-width: 2px !important; border-color: var(--accent) !important; background: rgba(0, 136, 204, 0.03) !important;">
                        <i class="bi bi-cloud-arrow-up text-accent" style="font-size: 3rem;"></i>
                        <p class="mt-2 small text-muted">Select an Excel or CSV file to import shop stocks.</p>
                        <div class="d-grid gap-2 px-4 mt-3">
                            <input type="file" name="excel_file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 mb-0" style="font-size:0.8rem; background: rgba(0, 136, 204, 0.08); border-color: rgba(0, 136, 204, 0.15); color: #005f9e;">
                        <i class="bi bi-info-circle-fill me-2"></i><strong>Tip:</strong> Need a starting point?
                        <a href="{{ route('shop-stock.import-template') }}" class="fw-bold text-accent text-decoration-none ms-1 me-2"><i class="bi bi-download me-1"></i>Download Template (.xlsx)</a> or
                        <a href="{{ route('shop-stock.export-available', request()->only('shop_id')) }}" class="fw-bold text-success text-decoration-none ms-1"><i class="bi bi-file-earmark-arrow-down me-1"></i>Download Available Stock (.xlsx)</a>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-accent"><i class="bi bi-upload me-1"></i>Import Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Render all Request Edit modals for Shop Admin at the bottom to avoid HTML/Bootstrap stacking issues inside the nested tables --}}
@if(auth()->user()->isShopAdmin())
@foreach($stocks as $st)
@if(!$st->is_admin_stock)
<div class="modal fade" id="requestEditModal{{ $st->id }}" tabindex="-1" aria-labelledby="requestEditModalLabel{{ $st->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="requestEditModalLabel{{ $st->id }}"><i class="bi bi-envelope-exclamation text-warning me-2"></i>Request Stock Edit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: var(--btn-close-filter, none);"></button>
            </div>
            <form action="{{ route('shop-stock.request-edit', $st) }}" method="POST">
                @csrf
                <div class="modal-body text-start">
                    <div class="mb-3">
                        <label class="form-label small fw-600">Product</label>
                        <input type="text" class="form-control form-control-sm" value="{{ $st->item->item_name }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-600">Current Remaining Quantity</label>
                        <input type="text" class="form-control form-control-sm" value="{{ $st->remaining_quantity }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="requested_quantity{{ $st->id }}" class="form-label small fw-600">Requested Quantity *</label>
                        <input type="number" name="requested_quantity" id="requested_quantity{{ $st->id }}" class="form-control form-control-sm" min="0" required placeholder="e.g. 15">
                    </div>
                    <div class="mb-3">
                        <label for="reason{{ $st->id }}" class="form-label small fw-600">Reason for Request *</label>
                        <textarea name="reason" id="reason{{ $st->id }}" class="form-control form-control-sm" rows="3" required placeholder="Describe why you need this edit (e.g. counting error during transfer receiving)"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-accent">Send Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach
@endif

<!-- Edit Alert Threshold Modal -->
<div class="modal fade" id="editAlertModal" tabindex="-1" aria-labelledby="editAlertModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="editAlertModalLabel"><i class="bi bi-bell-fill text-warning me-2"></i>Edit Alert Threshold</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: var(--btn-close-filter, none);"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary small mb-3">Set low-stock alert threshold for <strong id="alertItemName" class="" style="color:var(--text-primary);"></strong>.</p>
                <div class="mb-0">
                    <label for="alertThresholdInput" class="form-label small fw-600">Threshold (units) <span class="text-danger">*</span></label>
                    <input type="number" id="alertThresholdInput" class="form-control form-control-sm" min="1" required placeholder="e.g. 5">
                </div>
                <div id="alertModalError" class="text-danger small mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-warning fw-600" id="saveAlertBtn"><i class="bi bi-check-lg me-1"></i>Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Restock Modal -->
<div class="modal fade" id="quickRestockModal" tabindex="-1" aria-labelledby="quickRestockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background:var(--card-bg); border:1px solid var(--card-border); color:var(--text-primary);">
            <div class="modal-header" style="border-bottom:1px solid var(--card-border);">
                <h5 class="modal-title fw-700" id="quickRestockModalLabel"><i class="bi bi-arrow-left-right text-success me-2"></i>Quick Restock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="filter: var(--btn-close-filter, none);"></button>
            </div>
            <form action="{{ route('shop-stock.quick-restock') }}" method="POST">
                @csrf
                <div class="modal-body text-start">

                    <input type="hidden" name="shop_id" id="restockShopId">
                    <input type="hidden" name="item_id" id="restockItemId">
                    <input type="hidden" name="buying_price" id="restockBuyingPrice">
                    <input type="hidden" name="selling_price" id="restockSellingPrice">
                    <input type="hidden" name="low_stock_alert" id="restockLowStockAlert">
                    <input type="hidden" name="is_admin_stock" id="restockIsAdminStock">

                    @if(auth()->user()->isOwner())
                    {{-- Owner flow: stock transfer from warehouse --}}
                    <div class="alert alert-info py-2 px-3 mb-3" style="font-size:.82rem; background:rgba(57,178,255,.08); border-color:rgba(57,178,255,.25); color:#39b2ff;">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        This will create a <strong>stock transfer</strong> from the Main Warehouse to the shop.
                        The shop admin will confirm receipt before stock is added.
                    </div>
                    <p class="mb-3 text-secondary small">
                        Dispatching <strong id="restockItemName" class="text-white"></strong> from Main Warehouse to shop.
                    </p>
                    <div class="mb-2 p-2 rounded" style="background:rgba(63,185,80,.06); border:1px solid rgba(63,185,80,.18); font-size:.82rem;">
                        <span class="text-secondary">Warehouse Available:</span>
                        <strong id="restockWarehouseAvailable" class="text-success ms-1">—</strong>
                        <span class="text-secondary ms-1">units</span>
                        <div id="restockWarehouseWarning" class="text-danger small mt-1 d-none">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Requested quantity exceeds available warehouse stock!
                        </div>
                    </div>
                    @else
                    {{-- ShopAdmin flow: direct admin stock restock --}}
                    <p class="mb-3 text-secondary small">
                        Adding a new admin stock batch for <strong id="restockItemName" class="text-white"></strong>.
                    </p>
                    @endif

                    <div class="mb-3">
                        <label for="restock_quantity" class="form-label small fw-600">Quantity to Restock *</label>
                        <input type="number" name="quantity" id="restock_quantity" class="form-control form-control-sm" min="1" required placeholder="e.g. 20">
                    </div>

                    @if(!auth()->user()->isOwner())
                    <div class="mb-3">
                        <label for="restock_date" class="form-label small fw-600">Date Received *</label>
                        <input type="date" name="date_received" id="restock_date" class="form-control form-control-sm" required value="{{ now()->toDateString() }}">
                    </div>
                    @endif
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--card-border);">
                    <button type="button" class="btn btn-sm btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success" id="restockSubmitBtn">
                        @if(auth()->user()->isOwner())
                        <i class="bi bi-send me-1"></i> Dispatch to Shop
                        @else
                        <i class="bi bi-plus-circle me-1"></i> Save Restock
                        @endif
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const isOwner = {{ auth()->user()->isOwner() ? 'true' : 'false' }};
        const isShopAdmin = {{ auth()->user()->isShopAdmin() ? 'true' : 'false' }};

        var columns = [
            { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false, responsivePriority: 1000, className: 'min-tablet-l text-center check-col' },
            { data: 'iteration', name: 'iteration', responsivePriority: 1, className: 'all iter-col text-center' },
            { data: 'shop', name: 'shop', responsivePriority: 11, className: 'min-tablet-l shop-col' },
            { data: 'product', name: 'product', responsivePriority: 1, className: 'all product-col primary-col' },
            { data: 'category', name: 'category', responsivePriority: 6, className: 'min-tablet-l cat-col' },
            { data: 'initial_qty', name: 'initial_qty', responsivePriority: 8, className: 'min-tablet-l qty-col text-center' },
            { data: 'remaining_qty', name: 'remaining_qty', responsivePriority: 3, className: 'min-tablet-l qty-col text-center' },
            { data: 'alert_threshold', name: 'alert_threshold', responsivePriority: 10, className: 'min-tablet-l alert-col text-center' }
        ];

        if (isOwner || isShopAdmin) {
            columns.push({ data: 'buying_price', name: 'buying_price', responsivePriority: 5, className: 'min-tablet-l price-col text-end' });
        }
        columns.push({ data: 'selling_price', name: 'selling_price', responsivePriority: 4, className: 'min-tablet-l price-col text-end' });
        columns.push({ data: 'actions', name: 'actions', orderable: false, searchable: false, responsivePriority: 2, className: 'min-tablet-l actions-col text-end' });

        const table = $('#shopStockTable').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            pageLength: 10,
            lengthChange: true,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            ajax: {
                url: "{{ route('shop-stock.data') }}",
                data: function(d) {
                    d.shop_id = $('select[name="shop_id"]').val();
                    d.category_id = $('#filterCategory').val();
                    d.item_id = $('#filterProduct').val();
                }
            },
            columns: columns,
            order: [[3, 'asc']]
        });

        // ── Category & Product Filter Cascading ──────────────────────────
        const allShopProductOptions = $('#filterProduct option').clone();

        function refreshShopProductDropdown(categoryId, preserveSelectedId = null) {
            const $prod = $('#filterProduct');
            const wasSelect2 = $prod.hasClass('select2-hidden-accessible');
            if (wasSelect2) {
                $prod.select2('destroy');
            }

            $prod.empty();
            allShopProductOptions.each(function() {
                const optCatId = $(this).data('category-id');
                const optVal = $(this).val();
                if (!categoryId || optVal === '' || optCatId == categoryId) {
                    $prod.append($(this).clone());
                }
            });

            if (preserveSelectedId && $prod.find('option[value="' + preserveSelectedId + '"]').length > 0) {
                $prod.val(preserveSelectedId);
            } else {
                $prod.val('');
            }

            if (wasSelect2 && window.initSearchableSelect) {
                window.initSearchableSelect($prod);
            }
        }

        $('#filterCategory').on('change', function() {
            const selectedCatId = $(this).val();
            const currentProdId = $('#filterProduct').val();
            refreshShopProductDropdown(selectedCatId, currentProdId);
            table.ajax.reload();
        });

        $('#filterProduct').on('change', function() {
            const selectedProdId = $(this).val();
            if (selectedProdId) {
                const catId = $(this).find('option:selected').data('category-id');
                if (catId && !$('#filterCategory').val()) {
                    $('#filterCategory').val(catId);
                    if ($('#filterCategory').hasClass('select2-hidden-accessible')) {
                        $('#filterCategory').trigger('change.select2');
                    }
                    refreshShopProductDropdown(catId, selectedProdId);
                }
            }
            table.ajax.reload();
        });

        $('#btnResetFilters').on('click', function() {
            $('#filterCategory').val('');
            if ($('#filterCategory').hasClass('select2-hidden-accessible')) {
                $('#filterCategory').trigger('change.select2');
            }
            refreshShopProductDropdown('');
            table.ajax.reload();
        });
        // ── Edit Alert Threshold ──────────────────────────────────────────
        let alertEditIds = [];
        $(document).on('click', '.btn-edit-alert', function() {
            alertEditIds = $(this).data('ids');
            if (!Array.isArray(alertEditIds)) alertEditIds = JSON.parse(alertEditIds);
            const current = $(this).data('current');
            const item    = $(this).data('item');
            $('#alertItemName').text(item);
            $('#alertThresholdInput').val(current);
            $('#alertModalError').hide().text('');
            $('#saveAlertBtn').prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i>Save');
            new bootstrap.Modal(document.getElementById('editAlertModal')).show();
        });

        // ── Update Shop Stock Selling Price ─────────────────────────────
        $(document).on('click', '.btn-update-shop-selling-price', function() {
            const id = $(this).data('id');
            const itemName = $(this).data('item-name');
            const buyingPrice = parseFloat($(this).data('buying-price')) || 0;
            const sellingPrice = parseFloat($(this).data('selling-price')) || 0;
            const pendingPrice = parseFloat($(this).data('pending-price')) || sellingPrice;

            $('#modalItemName').text(itemName);
            $('#modalProposedPrice').text(pendingPrice.toLocaleString());
            $('#modalSellingPrice').val(pendingPrice || sellingPrice);
            $('#modalSellingPriceHidden').val(pendingPrice || sellingPrice);
            $('#approvePriceModal').data('buying-price', buyingPrice);
            $('#modalBuyingPriceHelp').html('<i class="bi bi-info-circle me-1"></i> Current Buying Price: <strong>TZS ' + buyingPrice.toLocaleString() + '</strong>. Selling price must be equal or higher.');

            $('#approvePriceForm').attr('action', '/shop-stock/' + id + '/price');
            if ($('#approvePriceForm input[name="_method"]').length === 0) {
                $('#approvePriceForm').append('<input type="hidden" name="_method" value="PATCH">');
            }

            $('#approveModalPriceWarning').hide();
            $('#approvePriceForm button[type="submit"]').prop('disabled', false);
            new bootstrap.Modal(document.getElementById('approvePriceModal')).show();
        });

        $('#modalSellingPrice').on('input', function() {
            const raw = $(this).val().replace(/[^0-9.]/g, '');
            const num = parseFloat(raw) || 0;
            $('#modalSellingPriceHidden').val(num);
            
            const buyingPrice = parseFloat($('#approvePriceModal').data('buying-price')) || 0;
            if (num > 0 && num < buyingPrice) {
                $('#approveModalPriceWarning').show();
                $('#approvePriceForm button[type="submit"]').prop('disabled', true);
            } else {
                $('#approveModalPriceWarning').hide();
                $('#approvePriceForm button[type="submit"]').prop('disabled', false);
            }
        });

        $('#saveAlertBtn').on('click', function() {
            const val = parseInt($('#alertThresholdInput').val());
            if (!val || val < 1) {
                $('#alertModalError').text('Please enter a valid threshold (min 1).').show();
                return;
            }
            $('#alertModalError').hide();
            const btn = $(this);
            btn.prop('disabled', true).html('<i class="bi bi-hourglass-split me-1"></i>Saving...');

            // Fire PATCH requests for each ID sequentially then reload
            const requests = alertEditIds.map(function(id) {
                return $.ajax({
                    url: '/shop-stock/' + id + '/alert',
                    type: 'POST',
                    data: { _method: 'PATCH', _token: '{{ csrf_token() }}', low_stock_alert: val }
                });
            });

            $.when.apply($, requests)
                .done(function() {
                    Swal.fire({ icon: 'success', title: 'Saved', text: 'Alert threshold updated!', timer: 1400, showConfirmButton: false, background: '#161b22', color: '#e6edf3' })
                        .then(() => location.reload());
                })
                .fail(function() {
                    btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i>Save');
                    $('#alertModalError').text('Failed to update. Please try again.').show();
                });
        });
        // ── Quick Restock Modal ───────────────────────────────────────────
        // Populating and opening Quick Restock Modal

        $('#shopStockTable tbody').on('click', '.btn-quick-restock', function() {
            const shopId = $(this).data('shop-id');
            const itemId = $(this).data('item-id');
            const itemName = $(this).data('item-name');
            const buyingPrice = $(this).data('buying-price');
            const sellingPrice = $(this).data('selling-price');
            const lowStockAlert = $(this).data('low-stock-alert');
            const isAdminStock = $(this).data('is-admin-stock');

            $('#restockShopId').val(shopId);
            $('#restockItemId').val(itemId);
            $('#restockItemName').text(itemName);
            $('#restockBuyingPrice').val(buyingPrice);
            $('#restockSellingPrice').val(sellingPrice);
            $('#restockLowStockAlert').val(lowStockAlert);
            $('#restockIsAdminStock').val(isAdminStock);

            // Clear previous quantity input and warnings
            $('#restock_quantity').val('').removeClass('is-invalid');
            $('#restockWarehouseWarning').addClass('d-none');
            $('#restockSubmitBtn').prop('disabled', false);

            @if(auth()->user()->isOwner())
            // Owner flow: fetch available warehouse stock for this item
            $('#restockWarehouseAvailable').text('Loading...');
            $.get('{{ route("shop-stock.warehouse-available") }}', { item_id: itemId })
                .done(function(res) {
                    const available = parseInt(res.available || 0);
                    $('#restockWarehouseAvailable').text(available.toLocaleString());
                    $('#restockWarehouseAvailable').data('available', available);
                    // Validate current qty input if already filled
                    const qty = parseInt($('#restock_quantity').val() || 0);
                    if (qty > 0 && qty > available) {
                        $('#restockWarehouseWarning').removeClass('d-none');
                        $('#restockSubmitBtn').prop('disabled', true);
                    }
                })
                .fail(function() {
                    $('#restockWarehouseAvailable').text('N/A');
                });
            @endif

            const modal = new bootstrap.Modal(document.getElementById('quickRestockModal'));
            modal.show();
        });

        @if(auth()->user()->isOwner())
        // Validate quantity vs warehouse availability in real-time (owner only)
        $('#restock_quantity').on('input', function() {
            const qty = parseInt($(this).val() || 0);
            const available = parseInt($('#restockWarehouseAvailable').data('available') || 0);
            if (available > 0 && qty > available) {
                $('#restockWarehouseWarning').removeClass('d-none');
                $('#restock_quantity').addClass('is-invalid');
                $('#restockSubmitBtn').prop('disabled', true);
            } else {
                $('#restockWarehouseWarning').addClass('d-none');
                $('#restock_quantity').removeClass('is-invalid');
                $('#restockSubmitBtn').prop('disabled', false);
            }
        });
        @endif
        // Toggle Expand/Collapse Child Row (Supports both Desktop DataTables and Mobile Responsive Drawer)
        $(document).on('click', '.toggle-child-details', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const btn = $(this);
            const icon = btn.find('i.bi');
            const tr = btn.closest('tr');
            
            // Function to apply full-width inline styles to responsive drawer elements
            function applyResponsiveFullWidth(container) {
                const dtrLi = container.closest('li');
                const dtrData = container.closest('.dtr-data');
                if (dtrLi.length) {
                    dtrLi.attr('style', 'display: flex !important; flex-direction: column !important; align-items: flex-start !important; width: 100% !important; box-sizing: border-box !important;');
                }
                if (dtrData.length) {
                    dtrData.addClass('has-expanded-template').attr('style', 'display: flex !important; flex-direction: column !important; align-items: flex-start !important; width: 100% !important; flex-basis: 100% !important; justify-content: flex-start !important; margin-top: 0.35rem !important; box-sizing: border-box !important;');
                }
            }

            // 1. Check if we are inside an already open DataTables Responsive child row / drawer
            const isInsideChildRow = tr.hasClass('child') || tr.hasClass('dtr-child') || btn.closest('.dtr-details').length > 0;

            if (isInsideChildRow) {
                const responsiveDrawer = btn.closest('tr.child, tr.dtr-child, .dtr-details');
                const template = responsiveDrawer.find('.child-details-template');
                if (template.length > 0) {
                    if (template.hasClass('d-none')) {
                        applyResponsiveFullWidth(template);
                        template.removeClass('d-none').hide().slideDown(200);
                        if (icon.length) icon.removeClass('bi-chevron-down').addClass('bi-chevron-up');
                        btn.removeClass('btn-outline-info').addClass('btn-info');
                    } else {
                        template.slideUp(200, function() {
                            $(this).addClass('d-none');
                        });
                        if (icon.length) icon.removeClass('bi-chevron-up').addClass('bi-chevron-down');
                        btn.removeClass('btn-info').addClass('btn-outline-info');
                    }
                }
                return;
            }

            // 2. Check if a DataTables Responsive child row exists right below this parent row (mobile mode)
            const nextChildRow = tr.next('tr.child, tr.dtr-child');
            if (nextChildRow.length > 0) {
                const template = nextChildRow.find('.child-details-template');
                if (template.length > 0) {
                    if (template.hasClass('d-none')) {
                        applyResponsiveFullWidth(template);
                        template.removeClass('d-none').hide().slideDown(200);
                        if (icon.length) icon.removeClass('bi-chevron-down').addClass('bi-chevron-up');
                        btn.removeClass('btn-outline-info').addClass('btn-info');
                    } else {
                        template.slideUp(200, function() {
                            $(this).addClass('d-none');
                        });
                        if (icon.length) icon.removeClass('bi-chevron-up').addClass('bi-chevron-down');
                        btn.removeClass('btn-info').addClass('btn-outline-info');
                    }
                    return;
                }
            }

            // 3. If Actions column is collapsed into the Responsive drawer (not visible in parent row), open the drawer first then expand batch details!
            const dtrControl = tr.find('td.dtr-control, .dtr-control');
            const isActionsHidden = tr.find('td.actions-col').is(':hidden');
            if (dtrControl.length > 0 && isActionsHidden) {
                dtrControl.trigger('click');
                setTimeout(() => {
                    const openChildRow = tr.next('tr.child, tr.dtr-child');
                    const template = openChildRow.find('.child-details-template');
                    if (template.length > 0 && template.hasClass('d-none')) {
                        applyResponsiveFullWidth(template);
                        template.removeClass('d-none').hide().slideDown(200);
                        openChildRow.find('.toggle-child-details i.bi').removeClass('bi-chevron-down').addClass('bi-chevron-up');
                        openChildRow.find('.toggle-child-details').removeClass('btn-outline-info').addClass('btn-info');
                    }
                }, 150);
                return;
            }

            // 4. Desktop mode: standard DataTables row child API
            const row = table.row(tr);
            if (row && row.child.isShown() && tr.hasClass('shown')) {
                row.child.hide();
                tr.removeClass('shown');
                if (icon.length) icon.removeClass('bi-chevron-up').addClass('bi-chevron-down');
                btn.removeClass('btn-info').addClass('btn-outline-info');
            } else if (row) {
                if (row.child.isShown()) {
                    tr.removeClass('parent');
                }
                const childHtml = tr.find('.child-details-template').html();
                if (childHtml) {
                    row.child(childHtml).show();
                    tr.addClass('shown');
                    if (icon.length) icon.removeClass('bi-chevron-down').addClass('bi-chevron-up');
                    btn.removeClass('btn-outline-info').addClass('btn-info');
                }
            }
        });

        function formatNumber(val) {
            let clean = val.replace(/,/g, '');
            if (isNaN(parseFloat(clean))) return '';
            let parts = clean.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return parts.join('.');
        }

        // Auto-comma formatter
        $('#modalSellingPrice').on('input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;

            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) {
                cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            }

            this.value = formatNumber(cleanVal);
            $('#modalSellingPriceHidden').val(cleanVal);

            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));

            // Realtime validation
            const buyingPrice = parseFloat($('#modalSellingPrice').data('buying-price') || 0);
            const enteredPrice = parseFloat(cleanVal || 0);
            const warning = $('#approveModalPriceWarning');
            const submitBtn = $('#approvePriceForm').find('button[type="submit"]');

            if (enteredPrice < buyingPrice) {
                warning.show();
                $('#modalSellingPrice').addClass('is-invalid');
                submitBtn.prop('disabled', true);
            } else {
                warning.hide();
                $('#modalSellingPrice').removeClass('is-invalid');
                submitBtn.prop('disabled', false);
            }
        });

        @if(auth()->user()->isShopAdmin())
        // Auto-comma formatter for Add Admin Stock Modal
        $('#addAdminStockModal').on('input', '.quantity-display-input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;
            let cleanVal = this.value.replace(/[^0-9]/g, '');
            this.value = formatNumber(cleanVal);
            $(this).closest('.product-block').find('.quantity-hidden-input').val(cleanVal);
            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));
        });

        $('#addAdminStockModal').on('input', '.buying-price-display-input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;
            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) {
                cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            }
            this.value = formatNumber(cleanVal);
            $(this).closest('.product-block').find('.buying-price-hidden-input').val(cleanVal);
            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));
            validateBlockPrices($(this).closest('.product-block'));
        });

        $('#addAdminStockModal').on('input', '.selling-price-display-input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;
            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) {
                cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            }
            this.value = formatNumber(cleanVal);
            $(this).closest('.product-block').find('.selling-price-hidden-input').val(cleanVal);
            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));
            validateBlockPrices($(this).closest('.product-block'));
        });

        function validateBlockPrices(block) {
            const buying = parseFloat(block.find('.buying-price-hidden-input').val() || 0);
            const selling = parseFloat(block.find('.selling-price-hidden-input').val() || 0);
            const warning = block.find('.price-warning');

            if (selling > 0 && buying > 0 && selling < buying) {
                warning.show();
                block.find('.selling-price-display-input').addClass('is-invalid');
            } else {
                warning.hide();
                block.find('.selling-price-display-input').removeClass('is-invalid');
            }
            validateAllPrices();
        }

        function validateAllPrices() {
            let isValid = true;
            $('#addAdminStockModal .product-block').each(function() {
                const buying = parseFloat($(this).find('.buying-price-hidden-input').val() || 0);
                const selling = parseFloat($(this).find('.selling-price-hidden-input').val() || 0);
                if (selling > 0 && buying > 0 && selling < buying) {
                    isValid = false;
                }
            });
            $('#addAdminStockModal').find('button[type="submit"]').prop('disabled', !isValid);
        }

        let productIndex = 0;
        $('#btnAddProduct').on('click', function() {
            productIndex++;
            const originalBlock = $('#adminStockProductsContainer .product-block').first();
            
            // Destroy Select2 on original before cloning
            originalBlock.find('select').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
            
            const newBlock = originalBlock.clone();
            
            // Re-initialize Select2 on original
            originalBlock.find('select').each(function() {
                if ($(this).find('option').length > 8 && window.initSearchableSelect) {
                    window.initSearchableSelect(this);
                }
            });
            
            newBlock.attr('data-index', productIndex);
            newBlock.find('.product-title').text('Product #' + (productIndex + 1));
            
            newBlock.find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    const newName = name.replace(/products\[\d+\]/, 'products[' + productIndex + ']');
                    $(this).attr('name', newName);
                }
                
                const id = $(this).attr('id');
                if (id) {
                    const newId = id.replace(/_\d+$/, '_' + productIndex);
                    $(this).attr('id', newId);
                    newBlock.find('label[for="' + id + '"]').attr('for', newId);
                }
            });
            
            newBlock.find('input[type="text"], input[type="number"]').val('');
            
            // Clean Select2 classes and reset select values in the cloned block
            newBlock.find('select').each(function() {
                $(this).removeClass('select2-hidden-accessible');
                $(this).val('');
                $(this).find('option').prop('selected', false);
                $(this).find('option').first().prop('selected', true);
            });
            newBlock.find('.select2-container').remove();
            
            newBlock.find('input[type="checkbox"]').prop('checked', false);
            newBlock.find('.quantity-hidden-input').val('');
            newBlock.find('.buying-price-hidden-input').val('');
            newBlock.find('.selling-price-hidden-input').val('');
            newBlock.find('.price-warning').hide();
            newBlock.find('.selling-price-display-input').removeClass('is-invalid');
            
            newBlock.find('.existing-product-group').show();
            newBlock.find('.new-product-group').hide();
            newBlock.find('.item-id-select').prop('required', true);
            newBlock.find('.new-item-name-input').prop('required', false);
            newBlock.find('.new-unit-id-select').prop('required', false).prop('disabled', true);
            newBlock.find('.unit-symbol-display').text('pc');
            
            newBlock.find('.btn-remove-product').removeClass('d-none');
            
            $('#adminStockProductsContainer').append(newBlock);
            
            // Initialize Select2 on the new block selects
            newBlock.find('select').each(function() {
                if ($(this).find('option').length > 8 && window.initSearchableSelect) {
                    window.initSearchableSelect(this);
                }
            });
            
            updateRemoveButtons();
        });

        $('#addAdminStockModal').on('click', '.btn-remove-product', function() {
            $(this).closest('.product-block').remove();
            reindexBlocks();
            updateRemoveButtons();
            validateAllPrices();
        });

        function reindexBlocks() {
            productIndex = 0;
            $('#adminStockProductsContainer .product-block').each(function() {
                const block = $(this);
                block.attr('data-index', productIndex);
                block.find('.product-title').text('Product #' + (productIndex + 1));
                
                block.find('input, select').each(function() {
                    const name = $(this).attr('name');
                    if (name) {
                        const newName = name.replace(/products\[\d+\]/, 'products[' + productIndex + ']');
                        $(this).attr('name', newName);
                    }
                    
                    const id = $(this).attr('id');
                    if (id) {
                        const newId = id.replace(/_\d+$/, '_' + productIndex);
                        $(this).attr('id', newId);
                        block.find('label[for="' + id + '"]').attr('for', newId);
                    }
                });
                productIndex++;
            });
            productIndex--;
        }

        function updateRemoveButtons() {
            const count = $('#adminStockProductsContainer .product-block').length;
            if (count > 1) {
                $('#adminStockProductsContainer .product-block .btn-remove-product').removeClass('d-none');
            } else {
                $('#adminStockProductsContainer .product-block .btn-remove-product').addClass('d-none');
            }
        }

        $('#addAdminStockModal').on('hidden.bs.modal', function() {
            $('#adminStockProductsContainer .product-block').slice(1).remove();
            
            const block = $('#adminStockProductsContainer .product-block').first();
            block.attr('data-index', 0);
            block.find('.product-title').text('Product #1');
            block.find('input[type="text"], input[type="number"]').val('');
            
            // Destroy Select2, reset select value, clean up layout before re-initializing
            block.find('select').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
                $(this).removeClass('select2-hidden-accessible');
                $(this).val('');
                $(this).find('option').prop('selected', false);
                $(this).find('option').first().prop('selected', true);
            });
            block.find('.select2-container').remove();
            
            block.find('input[type="checkbox"]').prop('checked', false);
            block.find('.quantity-hidden-input').val('');
            block.find('.buying-price-hidden-input').val('');
            block.find('.selling-price-hidden-input').val('');
            block.find('.price-warning').hide();
            block.find('.selling-price-display-input').removeClass('is-invalid');
            block.find('.existing-product-group').show();
            block.find('.new-product-group').hide();
            block.find('.item-id-select').prop('required', true);
            block.find('.new-item-name-input').prop('required', false);
            
            $('#date_received').val('{{ date("Y-m-d") }}');
            
            // Re-initialize Select2 on first row
            block.find('select').each(function() {
                if ($(this).find('option').length > 8 && window.initSearchableSelect) {
                    window.initSearchableSelect(this);
                }
            });
            
            productIndex = 0;
            updateRemoveButtons();
            validateAllPrices();
        });
        @endif

        $(document).on('click', '.btn-approve-price', function() {
            const url = $(this).data('url');
            const pendingPrice = $(this).data('pending-price');
            const buyingPrice = $(this).data('buying-price');
            const currentSellingPrice = $(this).data('current-selling-price');
            const itemName = $(this).data('item-name');
            const mode = $(this).data('mode');

            $('#approvePriceForm').attr('action', url);
            $('#modalItemName').text(itemName);

            if (mode === 'INDEPENDENT') {
                $('#approvePriceModalLabel').html('<i class="bi bi-shield-lock-fill text-warning me-2"></i>Update Selling Price');
                $('#modalInstructions').html(
                    'Main Store updated the transfer price for <strong class="text-white">' + itemName + '</strong>.<br>' +
                    'New transfer cost (Buying Price): <strong class="text-success">TZS ' + parseFloat(buyingPrice).toLocaleString() + '</strong>.<br>' +
                    'Please update your Selling Price to restore sales eligibility.'
                );

                const preFill = Math.max(parseFloat(currentSellingPrice), parseFloat(buyingPrice));
                const formattedPrice = formatNumber(preFill.toString());
                $('#modalSellingPrice').val(formattedPrice).data('buying-price', buyingPrice);
                $('#modalSellingPriceHidden').val(preFill);
            } else {
                $('#approvePriceModalLabel').html('<i class="bi bi-check-circle-fill text-success me-2"></i>Approve Price Change');
                $('#modalInstructions').html(
                    'Assign a new selling price for <strong class="text-white">' + itemName + '</strong>.<br>' +
                    'The owner proposed TZS <span class="fw-bold text-success">' + parseFloat(pendingPrice).toLocaleString() + '</span>.'
                );

                const preFill = Math.max(parseFloat(currentSellingPrice), parseFloat(pendingPrice));
                const formattedPrice = formatNumber(preFill.toString());
                $('#modalSellingPrice').val(formattedPrice).data('buying-price', pendingPrice);
                $('#modalSellingPriceHidden').val(preFill);
            }

            const minRequiredPrice = mode === 'INDEPENDENT' ? buyingPrice : pendingPrice;
            $('#modalBuyingPriceHelp').text('Minimum required price (Buying Price): TZS ' + parseFloat(minRequiredPrice).toLocaleString());

            // Reset styling and show warning if needed
            $('#modalSellingPrice').removeClass('is-invalid');
            $('#approveModalPriceWarning').hide();
            $('#approvePriceForm').find('button[type="submit"]').prop('disabled', false);

            const modal = new bootstrap.Modal(document.getElementById('approvePriceModal'));
            modal.show();
        });

        // Form validation
        $('#approvePriceForm').on('submit', function(e) {
            const buyingPrice = parseFloat($('#modalSellingPrice').data('buying-price'));
            const enteredPrice = parseFloat($('#modalSellingPriceHidden').val());

            if (enteredPrice < buyingPrice) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Price Too Low',
                    text: 'Selling price cannot be less than the buying price TZS ' + buyingPrice.toLocaleString() + '.',
                    background: '#161b22',
                    color: '#e6edf3'
                });
            }
        });

        @if(auth()->user()->isShopAdmin())

        function updateBlockCategoryFields(block) {
            const isNewProduct = block.find('.create-new-product-toggle').is(':checked');
            const isNewCategory = block.find('.create-new-category-toggle').is(':checked');

            if (isNewProduct) {
                if (isNewCategory) {
                    block.find('.existing-category-group').hide();
                    block.find('.category-id-select').val('').prop('required', false);
                    block.find('.new-category-group').show();
                    block.find('.new-category-name-input').prop('required', true);
                } else {
                    block.find('.new-category-group').hide();
                    block.find('.new-category-name-input').val('').prop('required', false);
                    block.find('.existing-category-group').show();
                    block.find('.category-id-select').prop('required', true);
                }
            } else {
                block.find('.category-id-select').prop('required', false);
                block.find('.new-category-name-input').prop('required', false);
            }
        }

        // Toggle new product inputs vs select product dropdown
        $('#addAdminStockModal').on('change', '.create-new-product-toggle', function() {
            const block = $(this).closest('.product-block');
            if (this.checked) {
                block.find('.existing-product-group').hide();
                block.find('.item-id-select').val('').prop('required', false);
                block.find('.new-product-group').show();
                block.find('.new-item-name-input').prop('required', true);
                block.find('.new-unit-id-select').prop('required', true).prop('disabled', false);
                const newUnitSym = block.find('.new-unit-id-select option:selected').data('symbol') || 'pc';
                block.find('.unit-symbol-display').text(newUnitSym);
                updateBlockCategoryFields(block);
            } else {
                block.find('.new-product-group').hide();
                block.find('.new-item-name-input').val('').prop('required', false);
                block.find('.new-unit-id-select').prop('required', false).prop('disabled', true);
                block.find('.existing-product-group').show();
                block.find('.item-id-select').prop('required', true);
                const itemUnitSym = block.find('.item-id-select option:selected').data('unit-symbol') || 'pc';
                block.find('.unit-symbol-display').text(itemUnitSym);
                updateBlockCategoryFields(block);
            }
        });

        // Update unit display when new product unit changes
        $('#addAdminStockModal').on('change', '.new-unit-id-select', function() {
            const sym = $(this).find('option:selected').data('symbol') || 'pc';
            $(this).closest('.product-block').find('.unit-symbol-display').text(sym);
        });

        // Toggle new category input vs category select dropdown
        $('#addAdminStockModal').on('change', '.create-new-category-toggle', function() {
            const block = $(this).closest('.product-block');
            updateBlockCategoryFields(block);
        });

        // Auto-suggest values when selecting a product (Admin Stock modal)
        $('#addAdminStockModal').on('change', '.item-id-select', function() {
            const block = $(this).closest('.product-block');
            const selectedOpt = $(this).find('option:selected');
            if (!selectedOpt.val()) {
                block.find('.buying-price-display-input').val('');
                block.find('.buying-price-hidden-input').val('');
                block.find('.selling-price-display-input').val('');
                block.find('.selling-price-hidden-input').val('');
                block.find('.unit-symbol-display').text('pc');
                return;
            }

            const unitSymbol = selectedOpt.data('unit-symbol') || 'pc';
            block.find('.unit-symbol-display').text(unitSymbol);

            const shopBuying = selectedOpt.data('admin-buying');
            const shopSelling = selectedOpt.data('admin-selling');
            const mainSelling = selectedOpt.data('main-selling');

            if (shopBuying && shopSelling) {
                block.find('.buying-price-hidden-input').val(shopBuying);
                block.find('.buying-price-display-input').val(formatNumber(shopBuying));
                block.find('.selling-price-hidden-input').val(shopSelling);
                block.find('.selling-price-display-input').val(formatNumber(shopSelling));
            } else if (mainSelling) {
                block.find('.buying-price-hidden-input').val(mainSelling);
                block.find('.buying-price-display-input').val(formatNumber(mainSelling));
                block.find('.selling-price-hidden-input').val('');
                block.find('.selling-price-display-input').val('');
            } else {
                block.find('.buying-price-display-input').val('');
                block.find('.buying-price-hidden-input').val('');
                block.find('.selling-price-display-input').val('');
                block.find('.selling-price-hidden-input').val('');
            }
            validateBlockPrices(block);
        });

        // Add Admin Stock Form validation & submit loader
        $('#addAdminStockModal form').on('submit', function(e) {
            let hasPriceError = false;
            let firstErrorPrice = 0;
            let firstErrorItem = '';

            $('#addAdminStockModal .product-block').each(function() {
                const buyingPrice = parseFloat($(this).find('.buying-price-hidden-input').val()) || 0;
                const sellingPrice = parseFloat($(this).find('.selling-price-hidden-input').val()) || 0;

                if (sellingPrice < buyingPrice) {
                    hasPriceError = true;
                    firstErrorPrice = buyingPrice;
                    const isNew = $(this).find('.create-new-product-toggle').is(':checked');
                    firstErrorItem = isNew ? $(this).find('.new-item-name-input').val() : $(this).find('.item-id-select option:selected').text();
                    return false; // break loop
                }
            });

            if (hasPriceError) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Price Too Low',
                    text: `Selling price for "${firstErrorItem}" cannot be less than the buying price TZS ${firstErrorPrice.toLocaleString()}.`,
                    background: '#161b22',
                    color: '#e6edf3'
                });
                return false;
            }

            const btn = $(this).find('button[type="submit"]');
            if (btn.data('submitting')) {
                e.preventDefault();
                return false;
            }

            btn.data('submitting', true);
            btn.prop('disabled', true);
            btn.html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Adding Stock...');
        });

        $('#addAdminStockModal').on('hidden.bs.modal', function() {
            const btn = $(this).find('button[type="submit"]');
            btn.data('submitting', false);
            btn.prop('disabled', false);
            btn.html('Add Stock');
        });
        @endif
        // Toggle shop components POS visibility per product (delegated for all DataTables pages)
        $(document).on('change', '.toggle-components-btn', function() {
            const isChecked = $(this).is(':checked');
            const shopStockId = $(this).data('id');
            const self = $(this);

            $.post("{{ route('settings.toggle-components') }}", {
                    _token: "{{ csrf_token() }}",
                    shop_stock_id: shopStockId,
                    enabled: isChecked ? 1 : 0
                })
                .done(function(res) {
                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Saved',
                            text: isChecked ? 'Manual components enabled for this product.' : 'Manual components disabled for this product.',
                            timer: 1500,
                            showConfirmButton: false,
                            background: '#161b22',
                            color: '#e6edf3'
                        });
                    }
                })
                .fail(function(err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to update setting. Please try again.',
                        background: '#161b22',
                        color: '#e6edf3'
                    });
                    self.prop('checked', !isChecked);
                });
        });

        function getSelectedStockIds() {
            const checkedIds = new Set();

            if (typeof table !== 'undefined' && table) {
                table.$('.stock-checkbox:checked').each(function() {
                    const id = $(this).data('id');
                    if (id) checkedIds.add(id);
                });

                table.$('.stock-checkbox-parent:checked').each(function() {
                    const ids = $(this).data('ids');
                    if (Array.isArray(ids)) {
                        ids.forEach(id => checkedIds.add(id));
                    }
                });
            } else {
                $('.stock-checkbox:checked').each(function() {
                    const id = $(this).data('id');
                    if (id) checkedIds.add(id);
                });

                $('.stock-checkbox-parent:checked').each(function() {
                    const ids = $(this).data('ids');
                    if (Array.isArray(ids)) {
                        ids.forEach(id => checkedIds.add(id));
                    }
                });
            }

            return Array.from(checkedIds);
        }

        function updateBulkActionsBar() {
            const checkedIds = getSelectedStockIds();
            const count = checkedIds.length;
            if (count > 0) {
                $('#selectedCountText').html(`<strong>${count}</strong> item(s) selected`);
                $('#bulkActionsBar').removeClass('d-none');
            } else {
                $('#bulkActionsBar').addClass('d-none');
            }
        }

        table.on('draw', function() {
            updateBulkActionsBar();
        });

        $('#checkAllStocks').on('change', function() {
            const isChecked = $(this).is(':checked');
            if (typeof table !== 'undefined' && table) {
                table.$('.stock-checkbox:not(:disabled)').prop('checked', isChecked);
                table.$('.stock-checkbox-parent:not(:disabled)').prop('checked', isChecked);
            }
            $('.stock-checkbox:not(:disabled)').prop('checked', isChecked);
            $('.stock-checkbox-parent:not(:disabled)').prop('checked', isChecked);
            $('#shopStockTable tbody .stock-checkbox:not(:disabled)').prop('checked', isChecked);
            updateBulkActionsBar();
        });

        $(document).on('change', '.stock-checkbox-parent', function() {
            const isChecked = $(this).is(':checked');
            const tr = $(this).closest('tr');
            const row = table.row(tr);
            if (row.child.isShown()) {
                row.child().find('.stock-checkbox:not(:disabled)').prop('checked', isChecked);
            }
            updateBulkActionsBar();
        });

        $(document).on('change', '.stock-checkbox', function() {
            updateBulkActionsBar();
            if (!$(this).is(':checked')) {
                $('#checkAllStocks').prop('checked', false);
            }
        });

        function sendBulkUpdate(enabled) {
            const checkedIds = getSelectedStockIds();
            if (checkedIds.length === 0) return;

            Swal.fire({
                title: 'Please wait...',
                html: 'Updating selected products components capability...',
                allowOutsideClick: false,
                background: '#161b22',
                color: '#e6edf3',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.post("{{ route('settings.toggle-components') }}", {
                    _token: "{{ csrf_token() }}",
                    shop_stock_ids: checkedIds,
                    enabled: enabled ? 1 : 0
                })
                .done(function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved',
                        text: 'Products updated successfully!',
                        timer: 1500,
                        showConfirmButton: false,
                        background: '#161b22',
                        color: '#e6edf3'
                    }).then(() => {
                        location.reload();
                    });
                })
                .fail(function(err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to perform bulk update. Please try again.',
                        background: '#161b22',
                        color: '#e6edf3'
                    });
                });
        }

        function sendCategoryComponentUpdate(enabled) {
            const categoryId = $('#categoryToggleSelect').val();
            if (!categoryId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Select Category',
                    text: 'Please select a category first.',
                    background: '#161b22',
                    color: '#e6edf3'
                });
                return;
            }

            const shopId = $('#categoryToggleShopId').val();
            const categoryName = $('#categoryToggleSelect option:selected').text();
            const actionText = enabled ? 'enable' : 'disable';

            Swal.fire({
                title: 'Please wait...',
                html: `Updating component capability for ${categoryName}...`,
                allowOutsideClick: false,
                background: '#161b22',
                color: '#e6edf3',
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.post("{{ route('settings.toggle-components') }}", {
                _token: "{{ csrf_token() }}",
                shop_stock_category_toggle: 1,
                category_id: categoryId,
                enabled: enabled ? 1 : 0,
                shop_id: shopId
            })
            .done(function(res) {
                $('#categoryComponentsModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Saved',
                    text: `Components ${actionText}d for category successfully!`,
                    timer: 1500,
                    showConfirmButton: false,
                    background: '#161b22',
                    color: '#e6edf3'
                }).then(() => {
                    location.reload();
                });
            })
            .fail(function(err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update category components. Please try again.',
                    background: '#161b22',
                    color: '#e6edf3'
                });
            });
        }

        function sendBulkDelete() {
            const checkedIds = getSelectedStockIds();

            if (checkedIds.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Selection',
                    text: 'Please select at least one stock item to delete.',
                    background: '#161b22',
                    color: '#e6edf3'
                });
                return;
            }

            Swal.fire({
                title: 'Delete Selected Stock Batches?',
                text: `Are you sure you want to delete ${checkedIds.length} selected stock batch(es)? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete selected!',
                cancelButtonText: 'Cancel',
                background: '#161b22',
                color: '#e6edf3'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Deleting...',
                        html: 'Please wait while selected stock items are being deleted.',
                        allowOutsideClick: false,
                        background: '#161b22',
                        color: '#e6edf3',
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: "{{ route('shop-stock.bulk-destroy') }}",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            _method: 'DELETE',
                            ids: checkedIds
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: res.message || 'Selected stock batches deleted successfully.',
                                timer: 1800,
                                showConfirmButton: false,
                                background: '#161b22',
                                color: '#e6edf3'
                            }).then(() => {
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            let errorMsg = 'Failed to delete selected stock batches. Please try again.';
                            let htmlContent = '';
                            
                            if (xhr.responseJSON) {
                                if (xhr.responseJSON.message) {
                                    errorMsg = xhr.responseJSON.message;
                                }
                                if (xhr.responseJSON.errors && Array.isArray(xhr.responseJSON.errors) && xhr.responseJSON.errors.length > 0) {
                                    htmlContent = '<div class="text-start mt-2 p-2 rounded" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.25); max-height: 220px; overflow-y: auto; font-size: 0.8rem; color: #f87171;"><ul class="mb-0 ps-3">' +
                                        xhr.responseJSON.errors.map(err => `<li>${err}</li>`).join('') +
                                        '</ul></div>';
                                }
                            }
                            
                            Swal.fire({
                                icon: 'error',
                                title: 'Bulk Delete Restricted',
                                html: htmlContent ? `<div class="mb-2 fw-semibold">${errorMsg}</div>${htmlContent}` : errorMsg,
                                background: '#161b22',
                                color: '#e6edf3',
                                confirmButtonColor: '#e94560'
                            });
                        }
                    });
                }
            });
        }

        @if(auth()->user()->allow_stock_addition)
        // Formatting for Owner Stock Modal inputs
        $('#addOwnerStockModal').on('input', '.owner-quantity-display-input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;
            let cleanVal = this.value.replace(/[^0-9]/g, '');
            this.value = formatNumber(cleanVal);
            $(this).closest('.product-block-owner').find('.owner-quantity-hidden-input').val(cleanVal);
            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));
        });

        $('#addOwnerStockModal').on('input', '.owner-buying-price-display-input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;
            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) {
                cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            }
            this.value = formatNumber(cleanVal);
            $(this).closest('.product-block-owner').find('.owner-buying-price-hidden-input').val(cleanVal);
            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));
            validateOwnerBlockPrices($(this).closest('.product-block-owner'));
        });

        $('#addOwnerStockModal').on('input', '.owner-selling-price-display-input', function() {
            let selectionStart = this.selectionStart;
            let origLength = this.value.length;
            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) {
                cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            }
            this.value = formatNumber(cleanVal);
            $(this).closest('.product-block-owner').find('.owner-selling-price-hidden-input').val(cleanVal);
            let newLength = this.value.length;
            this.setSelectionRange(selectionStart + (newLength - origLength), selectionStart + (newLength - origLength));
            validateOwnerBlockPrices($(this).closest('.product-block-owner'));
        });

        function validateOwnerBlockPrices(block) {
            const buying = parseFloat(block.find('.owner-buying-price-hidden-input').val() || 0);
            const selling = parseFloat(block.find('.owner-selling-price-hidden-input').val() || 0);
            const warning = block.find('.owner-price-warning');

            if (selling > 0 && buying > 0 && selling < buying) {
                warning.show();
                block.find('.owner-selling-price-display-input').addClass('is-invalid');
            } else {
                warning.hide();
                block.find('.owner-selling-price-display-input').removeClass('is-invalid');
            }
            validateAllOwnerPrices();
        }

        function validateAllOwnerPrices() {
            let isValid = true;
            $('#addOwnerStockModal .product-block-owner').each(function() {
                const buying = parseFloat($(this).find('.owner-buying-price-hidden-input').val() || 0);
                const selling = parseFloat($(this).find('.owner-selling-price-hidden-input').val() || 0);
                if (selling > 0 && buying > 0 && selling < buying) {
                    isValid = false;
                }
            });
            $('#addOwnerStockModal').find('button[type="submit"]').prop('disabled', !isValid);
        }

        function updateOwnerBlockCategoryFields(block) {
            const isNewProduct = block.find('.owner-create-new-product-toggle').is(':checked');
            const isNewCategory = block.find('.owner-create-new-category-toggle').is(':checked');

            if (isNewProduct) {
                if (isNewCategory) {
                    block.find('.owner-existing-category-group').hide();
                    block.find('.owner-category-id-select').val('').prop('required', false);
                    block.find('.owner-new-category-group').show();
                    block.find('.owner-new-category-name-input').prop('required', true);
                } else {
                    block.find('.owner-new-category-group').hide();
                    block.find('.owner-new-category-name-input').val('').prop('required', false);
                    block.find('.owner-existing-category-group').show();
                    block.find('.owner-category-id-select').prop('required', true);
                }
            } else {
                block.find('.owner-category-id-select').prop('required', false);
                block.find('.owner-new-category-name-input').prop('required', false);
            }
        }

        // Toggle new product inputs vs select product dropdown (Owner Stock)
        $('#addOwnerStockModal').on('change', '.owner-create-new-product-toggle', function() {
            const block = $(this).closest('.product-block-owner');
            if (this.checked) {
                block.find('.owner-existing-product-group').hide();
                block.find('.owner-item-id-select').val('').prop('required', false);
                block.find('.owner-new-product-group').show();
                block.find('.owner-new-item-name-input').prop('required', true);
                block.find('.owner-new-unit-id-select').prop('required', true).prop('disabled', false);
                const newUnitSym = block.find('.owner-new-unit-id-select option:selected').data('symbol') || 'pc';
                block.find('.owner-unit-symbol-display').text(newUnitSym);
                updateOwnerBlockCategoryFields(block);
            } else {
                block.find('.owner-new-product-group').hide();
                block.find('.owner-new-item-name-input').val('').prop('required', false);
                block.find('.owner-new-unit-id-select').prop('required', false).prop('disabled', true);
                block.find('.owner-existing-product-group').show();
                block.find('.owner-item-id-select').prop('required', true);
                const itemUnitSym = block.find('.owner-item-id-select option:selected').data('unit-symbol') || 'pc';
                block.find('.owner-unit-symbol-display').text(itemUnitSym);
                updateOwnerBlockCategoryFields(block);
            }
        });

        // Update unit display when new product unit changes (Owner Stock)
        $('#addOwnerStockModal').on('change', '.owner-new-unit-id-select', function() {
            const sym = $(this).find('option:selected').data('symbol') || 'pc';
            $(this).closest('.product-block-owner').find('.owner-unit-symbol-display').text(sym);
        });

        // Toggle new category input vs category select dropdown (Owner Stock)
        $('#addOwnerStockModal').on('change', '.owner-create-new-category-toggle', function() {
            const block = $(this).closest('.product-block-owner');
            updateOwnerBlockCategoryFields(block);
        });

        // Auto-suggest values when selecting a product (Owner Stock modal)
        $('#addOwnerStockModal').on('change', '.owner-item-id-select', function() {
            const block = $(this).closest('.product-block-owner');
            const selectedOpt = $(this).find('option:selected');
            if (!selectedOpt.val()) {
                block.find('.owner-buying-price-display-input').val('');
                block.find('.owner-buying-price-hidden-input').val('');
                block.find('.owner-selling-price-display-input').val('');
                block.find('.owner-selling-price-hidden-input').val('');
                block.find('.owner-unit-symbol-display').text('pc');
                return;
            }

            const unitSymbol = selectedOpt.data('unit-symbol') || 'pc';
            block.find('.owner-unit-symbol-display').text(unitSymbol);

            const shopBuying = selectedOpt.data('owner-buying');
            const shopSelling = selectedOpt.data('owner-selling');
            const mainSelling = selectedOpt.data('main-selling');

            if (shopBuying && shopSelling) {
                block.find('.owner-buying-price-hidden-input').val(shopBuying);
                block.find('.owner-buying-price-display-input').val(formatNumber(shopBuying));
                block.find('.owner-selling-price-hidden-input').val(shopSelling);
                block.find('.owner-selling-price-display-input').val(formatNumber(shopSelling));
            } else if (mainSelling) {
                block.find('.owner-buying-price-hidden-input').val(mainSelling);
                block.find('.owner-buying-price-display-input').val(formatNumber(mainSelling));
                block.find('.owner-selling-price-hidden-input').val('');
                block.find('.owner-selling-price-display-input').val('');
            } else {
                block.find('.owner-buying-price-display-input').val('');
                block.find('.owner-buying-price-hidden-input').val('');
                block.find('.owner-selling-price-display-input').val('');
                block.find('.owner-selling-price-hidden-input').val('');
            }
            validateOwnerBlockPrices(block);
        });

        // Dynamic clone/reindex/remove handler for repeatable Owner Stock rows
        let ownerProductIndex = 0;
        $('#btnOwnerAddProduct').on('click', function() {
            ownerProductIndex++;
            const originalBlock = $('#ownerStockProductsContainer .product-block-owner').first();
            
            // Destroy Select2 on original before cloning
            originalBlock.find('select').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
            });
            
            const newBlock = originalBlock.clone();
            
            // Re-initialize Select2 on original
            originalBlock.find('select').each(function() {
                if ($(this).find('option').length > 8 && window.initSearchableSelect) {
                    window.initSearchableSelect(this);
                }
            });
            
            newBlock.attr('data-index', ownerProductIndex);
            newBlock.find('.product-title').text('Product #' + (ownerProductIndex + 1));
            
            newBlock.find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    const newName = name.replace(/products\[\d+\]/, 'products[' + ownerProductIndex + ']');
                    $(this).attr('name', newName);
                }
                
                const id = $(this).attr('id');
                if (id) {
                    const newId = id.replace(/_\d+$/, '_' + ownerProductIndex);
                    $(this).attr('id', newId);
                    newBlock.find('label[for="' + id + '"]').attr('for', newId);
                }
            });
            
            newBlock.find('input[type="text"], input[type="number"]').val('');
            
            // Clean Select2 classes and reset select values in the cloned block
            newBlock.find('select').each(function() {
                $(this).removeClass('select2-hidden-accessible');
                $(this).val('');
                $(this).find('option').prop('selected', false);
                $(this).find('option').first().prop('selected', true);
            });
            newBlock.find('.select2-container').remove();
            
            newBlock.find('input[type="checkbox"]').prop('checked', false);
            newBlock.find('.owner-quantity-hidden-input').val('');
            newBlock.find('.owner-buying-price-hidden-input').val('');
            newBlock.find('.owner-selling-price-hidden-input').val('');
            newBlock.find('.owner-price-warning').hide();
            newBlock.find('.owner-selling-price-display-input').removeClass('is-invalid');
            
            newBlock.find('.owner-existing-product-group').show();
            newBlock.find('.owner-new-product-group').hide();
            newBlock.find('.owner-item-id-select').prop('required', true);
            newBlock.find('.owner-new-item-name-input').prop('required', false);
            newBlock.find('.owner-new-unit-id-select').prop('required', false).prop('disabled', true);
            newBlock.find('.owner-unit-symbol-display').text('pc');
            
            newBlock.find('.btn-remove-owner-product').removeClass('d-none');
            
            $('#ownerStockProductsContainer').append(newBlock);
            
            // Initialize Select2 on the new block selects
            newBlock.find('select').each(function() {
                if ($(this).find('option').length > 8 && window.initSearchableSelect) {
                    window.initSearchableSelect(this);
                }
            });
            
            updateOwnerRemoveButtons();
        });

        $('#addOwnerStockModal').on('click', '.btn-remove-owner-product', function() {
            $(this).closest('.product-block-owner').remove();
            reindexOwnerBlocks();
            updateOwnerRemoveButtons();
            validateAllOwnerPrices();
        });

        function reindexOwnerBlocks() {
            ownerProductIndex = 0;
            $('#ownerStockProductsContainer .product-block-owner').each(function() {
                const block = $(this);
                block.attr('data-index', ownerProductIndex);
                block.find('.product-title').text('Product #' + (ownerProductIndex + 1));
                
                block.find('input, select').each(function() {
                    const name = $(this).attr('name');
                    if (name) {
                        const newName = name.replace(/products\[\d+\]/, 'products[' + ownerProductIndex + ']');
                        $(this).attr('name', newName);
                    }
                    
                    const id = $(this).attr('id');
                    if (id) {
                        const newId = id.replace(/_\d+$/, '_' + ownerProductIndex);
                        $(this).attr('id', newId);
                        block.find('label[for="' + id + '"]').attr('for', newId);
                    }
                });
                ownerProductIndex++;
            });
            ownerProductIndex--;
        }

        function updateOwnerRemoveButtons() {
            const count = $('#ownerStockProductsContainer .product-block-owner').length;
            if (count > 1) {
                $('#ownerStockProductsContainer .product-block-owner .btn-remove-owner-product').removeClass('d-none');
            } else {
                $('#ownerStockProductsContainer .product-block-owner .btn-remove-owner-product').addClass('d-none');
            }
        }

        $('#addOwnerStockModal').on('hidden.bs.modal', function() {
            $('#ownerStockProductsContainer .product-block-owner').slice(1).remove();
            
            const block = $('#ownerStockProductsContainer .product-block-owner').first();
            block.attr('data-index', 0);
            block.find('.product-title').text('Product #1');
            block.find('input[type="text"], input[type="number"]').val('');
            
            // Destroy Select2, reset select value, clean up layout before re-initializing
            block.find('select').each(function() {
                if ($(this).hasClass('select2-hidden-accessible')) {
                    $(this).select2('destroy');
                }
                $(this).removeClass('select2-hidden-accessible');
                $(this).val('');
                $(this).find('option').prop('selected', false);
                $(this).find('option').first().prop('selected', true);
            });
            block.find('.select2-container').remove();
            
            block.find('input[type="checkbox"]').prop('checked', false);
            block.find('.owner-quantity-hidden-input').val('');
            block.find('.owner-buying-price-hidden-input').val('');
            block.find('.owner-selling-price-hidden-input').val('');
            block.find('.owner-price-warning').hide();
            block.find('.owner-selling-price-display-input').removeClass('is-invalid');
            block.find('.owner-existing-product-group').show();
            block.find('.owner-new-product-group').hide();
            block.find('.owner-item-id-select').prop('required', true);
            block.find('.owner-new-item-name-input').prop('required', false);
            
            $('#owner_date_received').val('{{ date("Y-m-d") }}');
            
            // Re-initialize Select2 on first row
            block.find('select').each(function() {
                if ($(this).find('option').length > 8 && window.initSearchableSelect) {
                    window.initSearchableSelect(this);
                }
            });
            
            ownerProductIndex = 0;
            updateOwnerRemoveButtons();
            validateAllOwnerPrices();

            const btn = $(this).find('button[type="submit"]');
            btn.data('submitting', false);
            btn.prop('disabled', false);
            btn.html('Add Owner Stock');
        });

        // Add Owner Stock Form validation & submit loader
        $('#addOwnerStockModal form').on('submit', function(e) {
            let hasPriceError = false;
            let firstErrorPrice = 0;
            let firstErrorItem = '';

            $('#addOwnerStockModal .product-block-owner').each(function() {
                const buyingPrice = parseFloat($(this).find('.owner-buying-price-hidden-input').val()) || 0;
                const sellingPrice = parseFloat($(this).find('.owner-selling-price-hidden-input').val()) || 0;

                if (sellingPrice < buyingPrice) {
                    hasPriceError = true;
                    firstErrorPrice = buyingPrice;
                    const isNew = $(this).find('.owner-create-new-product-toggle').is(':checked');
                    firstErrorItem = isNew ? $(this).find('.owner-new-item-name-input').val() : $(this).find('.owner-item-id-select option:selected').text();
                    return false; // break loop
                }
            });

            if (hasPriceError) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Price Too Low',
                    text: `Selling price for "${firstErrorItem}" cannot be less than the buying price TZS ${firstErrorPrice.toLocaleString()}.`,
                    background: '#161b22',
                    color: '#e6edf3'
                });
                return false;
            }

            const btn = $(this).find('button[type="submit"]');
            if (btn.data('submitting')) {
                e.preventDefault();
                return false;
            }

            btn.data('submitting', true);
            btn.prop('disabled', true);
            btn.html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Adding Owner Stock...');
        });
        @endif

        @if(auth()->user()->isOwner() || auth()->user()->isShopAdmin())
        $('#bulkEnableBtn').on('click', () => sendBulkUpdate(true));
        $('#bulkDisableBtn').on('click', () => sendBulkUpdate(false));
        $('#btnEnableCategoryComp').on('click', () => sendCategoryComponentUpdate(true));
        $('#btnDisableCategoryComp').on('click', () => sendCategoryComponentUpdate(false));
        @endif
        $('#bulkDeleteBtn').on('click', sendBulkDelete);

        // ── Transfer Admin Stock to Owner Stock Handler ──────────────────
        $(document).on('click', '.btn-transfer-to-owner', function(e) {
            e.preventDefault();
            const id = $(this).data('id');
            const itemName = $(this).data('item-name');
            const totalQty = parseInt($(this).data('total-qty') || 0);
            const soldQty = parseInt($(this).data('sold-qty') || 0);
            const remainingQty = parseInt($(this).data('remaining-qty') || 0);
            const buyingPrice = parseFloat($(this).data('buying-price') || 0);
            const sellingPrice = parseFloat($(this).data('selling-price') || 0);

            $('#transferItemName').text(itemName);
            $('#transferBatchId').text('#' + id);
            $('#transferInitialQty').text(totalQty);
            $('#transferSoldQty').text(soldQty);
            $('#transferRemainingQty').text(remainingQty);

            // Populate price fields
            $('#transferBuyingPrice').val(buyingPrice);
            $('#transferBuyingPriceDisplay').val(formatNumber(buyingPrice.toString()));
            $('#transferSellingPrice').val(sellingPrice);
            $('#transferSellingPriceDisplay').val(formatNumber(sellingPrice.toString()));

            const scenarioAlert = $('#transferScenarioAlert');
            if (soldQty === 0) {
                scenarioAlert.removeClass('alert-warning').addClass('alert-info')
                    .html('<i class="bi bi-info-circle-fill me-1"></i> <strong>Full Transfer:</strong> No sales have occurred for this batch yet. All <strong>' + remainingQty + '</strong> unit(s) will be converted directly into Owner Stock.');
            } else {
                scenarioAlert.removeClass('alert-info').addClass('alert-warning')
                    .html('<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Partial Transfer:</strong> <strong>' + soldQty + '</strong> unit(s) have already been sold as Admin Stock and will be <strong>retained as finished stock</strong> with 0 remaining to safeguard past receipts & audit reports. The remaining <strong>' + remainingQty + '</strong> unit(s) will be transferred into a new Owner Stock batch.');
            }

            $('#transferPriceWarning').hide();
            $('#confirmTransferBtn').prop('disabled', false);

            const formAction = '{{ url("shop-stock") }}/' + id + '/transfer-to-owner';
            $('#transferToOwnerForm').attr('action', formAction);

            $('#transferToOwnerModal').modal('show');
        });

        // Price formatting & validation inside Transfer Modal
        function validateTransferModalPrices() {
            const buying = parseFloat($('#transferBuyingPrice').val() || 0);
            const selling = parseFloat($('#transferSellingPrice').val() || 0);
            const warning = $('#transferPriceWarning');
            const btn = $('#confirmTransferBtn');

            if (selling < buying) {
                warning.show();
                $('#transferSellingPriceDisplay').addClass('is-invalid');
                btn.prop('disabled', true);
            } else {
                warning.hide();
                $('#transferSellingPriceDisplay').removeClass('is-invalid');
                btn.prop('disabled', false);
            }
        }

        $('#transferBuyingPriceDisplay').on('input', function() {
            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            this.value = formatNumber(cleanVal);
            $('#transferBuyingPrice').val(cleanVal);
            validateTransferModalPrices();
        });

        $('#transferSellingPriceDisplay').on('input', function() {
            let cleanVal = this.value.replace(/[^0-9.]/g, '');
            let dotCount = (cleanVal.match(/\./g) || []).length;
            if (dotCount > 1) cleanVal = cleanVal.substr(0, cleanVal.lastIndexOf('.'));
            this.value = formatNumber(cleanVal);
            $('#transferSellingPrice').val(cleanVal);
            validateTransferModalPrices();
        });

        $('#transferToOwnerForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const btn = $('#confirmTransferBtn');
            const url = form.attr('action');

            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Transferring...');

            $.ajax({
                url: url,
                method: 'POST',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function(res) {
                    $('#transferToOwnerModal').modal('hide');
                    btn.prop('disabled', false).html('<i class="bi bi-arrow-left-right me-1"></i>Confirm Transfer');

                    Swal.fire({
                        icon: 'success',
                        title: 'Stock Transferred!',
                        text: res.message || 'Admin stock transferred to Owner stock successfully.',
                        background: '#161b22',
                        color: '#e6edf3',
                        confirmButtonColor: '#238636'
                    }).then(() => {
                        if (typeof table !== 'undefined') {
                            table.ajax.reload(null, false);
                        } else {
                            window.location.reload();
                        }
                    });
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-arrow-left-right me-1"></i>Confirm Transfer');
                    const err = xhr.responseJSON?.message || 'Failed to transfer stock. Please try again.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Transfer Error',
                        text: err,
                        background: '#161b22',
                        color: '#e6edf3'
                    });
                }
            });
        });

        $(document).on('click', '.confirm-delete-btn', function(e) {
            e.preventDefault();
            const form = $(this).closest('form');
            Swal.fire({
                title: 'Delete Stock Batch?',
                text: "Are you sure you want to delete this stock batch? This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                background: '#161b22',
                color: '#e6edf3'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush