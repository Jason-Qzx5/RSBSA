@extends('layouts.app')

@section('title', 'RSBSA_BasicCommodityStatistics - RSBSA Statistical Monitoring System')

@section('styles')
<style>
    .commodity-page { display:grid; gap:1rem; }
    .commodity-hero { position:relative; overflow:hidden; border-radius:24px; padding:1rem 1.1rem; background:radial-gradient(circle at top right, rgba(244, 211, 94, 0.18), transparent 22%), linear-gradient(135deg, rgba(208, 232, 182, 0.94) 0%, rgba(163, 206, 124, 0.94) 100%); border:1px solid rgba(230, 245, 237, 0.18); box-shadow:0 18px 42px rgba(0, 0, 0, 0.14); color:#122311; }
    .commodity-hero::after { content:""; position:absolute; inset:auto -40px -52px auto; width:220px; height:220px; background:radial-gradient(circle, rgba(255, 255, 255, 0.18) 0%, transparent 70%); pointer-events:none; }
    .commodity-hero-grid { display:grid; grid-template-columns:auto 1fr auto; gap:0.9rem; align-items:center; }
    .commodity-hero-logo, .commodity-hero-icon { width:62px; height:62px; border-radius:18px; display:grid; place-items:center; background:rgba(255, 255, 255, 0.7); box-shadow:inset 0 1px 0 rgba(255, 255, 255, 0.55), 0 8px 18px rgba(36, 57, 27, 0.1); }
    .commodity-hero-logo img { width:48px; height:48px; object-fit:contain; }
    .commodity-hero-icon i { font-size:1.7rem; color:#163315; }
    .commodity-kicker { display:inline-flex; align-items:center; gap:0.4rem; padding:0.22rem 0.55rem; border-radius:999px; background:rgba(18, 35, 17, 0.08); font-size:0.64rem; letter-spacing:0.08em; text-transform:uppercase; font-weight:700; color:rgba(18, 35, 17, 0.72); margin-bottom:0.45rem; }
    .commodity-hero h1 { margin:0; font-size:clamp(1.2rem, 1.8vw, 1.7rem); line-height:1.08; font-weight:800; letter-spacing:-0.03em; color:#102210; }
    .commodity-hero p { margin:0.4rem 0 0; max-width:920px; color:rgba(18, 35, 17, 0.78); font-size:0.84rem; line-height:1.45; }
    .commodity-alert { display:flex; align-items:flex-start; gap:0.7rem; border-radius:18px; padding:0.8rem 0.9rem; background:rgba(233, 177, 81, 0.16); border:1px solid rgba(233, 177, 81, 0.22); color:#f6eed5; font-size:0.88rem; }
    .commodity-alert i { margin-top:0.1rem; color:#f0c56a; }
    .commodity-layout { display:grid; grid-template-columns:minmax(250px, 290px) minmax(0, 1fr); gap:1rem; align-items:start; }
    .commodity-sidebar, .commodity-panel { border-radius:28px; background:linear-gradient(180deg, rgba(255, 255, 255, 0.055), rgba(255, 255, 255, 0.03)); border:1px solid rgba(230, 245, 237, 0.08); box-shadow:var(--panel-shadow); backdrop-filter:blur(18px); }
    .commodity-sidebar { padding:0.9rem; position:sticky; top:82px; }
    .commodity-sidebar-head, .commodity-panel-head { display:flex; justify-content:space-between; align-items:flex-start; gap:0.65rem; margin-bottom:0.75rem; }
    .commodity-sidebar-head h2, .commodity-panel-head h2 { margin:0; color:#f4fcf8; font-size:0.98rem; font-weight:800; letter-spacing:-0.02em; }
    .commodity-panel-head p, .commodity-sidebar-head p { margin:0.2rem 0 0; color:var(--soft-ink); font-size:0.8rem; max-width:58ch; }
    .commodity-section-label { display:block; margin-bottom:0.3rem; color:#dcece6; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; }
    .commodity-filter-block + .commodity-filter-block { margin-top:0.8rem; }
    .commodity-filter-actions { display:grid; grid-template-columns:1fr 1fr; gap:0.55rem; margin-top:0.8rem; }
    .commodity-commodity-list { max-height:240px; overflow:auto; padding-right:0.1rem; display:grid; gap:0.3rem; }
    .commodity-option { display:flex; align-items:center; gap:0.55rem; padding:0.5rem 0.6rem; border-radius:14px; background:rgba(255, 255, 255, 0.035); border:1px solid rgba(230, 245, 237, 0.06); transition:border-color 0.18s ease, background 0.18s ease; }
    .commodity-option:hover { border-color:rgba(124, 224, 191, 0.22); background:rgba(255, 255, 255, 0.05); }
    .commodity-option input { width:17px; height:17px; accent-color:#74d89f; }
    .commodity-option span { color:#f4fcf8; font-weight:600; font-size:0.84rem; }
    .commodity-sidebar-note { margin-top:0.8rem; padding:0.75rem; border-radius:16px; background:rgba(255, 255, 255, 0.04); border:1px solid rgba(230, 245, 237, 0.06); color:var(--soft-ink); font-size:0.8rem; line-height:1.45; }
    .commodity-main { display:grid; gap:1rem; }
    .commodity-summary-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:0.75rem; }
    .commodity-summary-grid > * { height:100%; }
    .commodity-stat { position:relative; overflow:hidden; padding:0.85rem 0.9rem 0.95rem; border-radius:20px; background:linear-gradient(135deg, rgba(52, 74, 64, 0.76) 0%, rgba(31, 47, 41, 0.78) 100%); border:1px solid rgba(230, 245, 237, 0.08); box-shadow:0 16px 30px rgba(0, 0, 0, 0.18); }
    .commodity-stat::after { content:""; position:absolute; inset:auto -16px -18px auto; width:92px; height:92px; border-radius:50%; background:rgba(255, 255, 255, 0.04); }
    .commodity-stat-label { display:block; color:rgba(235, 247, 241, 0.6); font-size:0.67rem; text-transform:uppercase; letter-spacing:0.08em; font-weight:700; margin-bottom:0.45rem; }
    .commodity-stat-value { display:block; color:#f9fdfb; font-size:clamp(1.2rem, 1.8vw, 1.7rem); line-height:1; font-weight:800; letter-spacing:-0.04em; }
    .commodity-stat-meta { margin-top:0.45rem; color:rgba(235, 247, 241, 0.72); font-size:0.79rem; line-height:1.35; }
    .commodity-insights { display:grid; grid-template-columns:minmax(0, 1.15fr) minmax(320px, 0.85fr); gap:0.9rem; align-items:stretch; }
    .commodity-insights > .commodity-panel { height:100%; display:flex; flex-direction:column; }
    .commodity-panel { padding:0.95rem 1rem 1rem; }
    .commodity-chart-wrap { position:relative; min-height:220px; flex:1; }
    .commodity-status-list { display:grid; gap:0.55rem; flex:1; align-content:start; }
    .commodity-status-item { display:flex; justify-content:space-between; align-items:center; gap:0.8rem; padding:0.62rem 0.72rem; border-radius:16px; background:rgba(255, 255, 255, 0.035); border:1px solid rgba(230, 245, 237, 0.06); }
    .commodity-status-item strong { display:block; color:#f5fdfa; font-size:0.86rem; }
    .commodity-status-item small { color:var(--soft-ink); font-size:0.75rem; }
    .commodity-badge { display:inline-flex; align-items:center; justify-content:center; min-width:88px; padding:0.32rem 0.55rem; border-radius:999px; font-size:0.67rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; }
    .commodity-badge.is-ready { background:rgba(80, 208, 154, 0.18); color:#93f0c1; }
    .commodity-badge.is-waiting { background:rgba(233, 177, 81, 0.18); color:#f4cf81; }
    .commodity-badge.is-live { background:rgba(100, 176, 255, 0.18); color:#b5d7ff; }
    .commodity-badge.is-loading { background:rgba(124, 224, 191, 0.18); color:#a5f4d8; }
    .commodity-badge.is-error { background:rgba(236, 112, 112, 0.18); color:#ffc0c0; }
    .commodity-matrix-panel { padding:0.95rem 1rem 1rem; }
    .commodity-toolbar { display:grid; grid-template-columns:minmax(280px, 1fr) auto; gap:0.75rem; align-items:center; margin-bottom:0.75rem; padding:0.8rem; border-radius:20px; background:rgba(255, 255, 255, 0.03); border:1px solid rgba(230, 245, 237, 0.06); }
    .commodity-toolbar-group { display:flex; align-items:center; gap:0.55rem; flex-wrap:wrap; }
    .commodity-toolbar-group:first-child { min-width:0; }
    .commodity-toolbar-group:first-child .form-control { flex:1 1 280px; min-width:220px; }
    .commodity-toolbar-group:last-child { justify-content:flex-end; }
    .commodity-toolbar-group .btn { min-width:112px; }
    .commodity-chip-list { display:flex; flex-wrap:wrap; gap:0.45rem; padding:0.7rem 0.8rem; border-radius:18px; background:rgba(255, 255, 255, 0.025); border:1px solid rgba(230, 245, 237, 0.05); }
    .commodity-chip { display:inline-flex; align-items:center; gap:0.35rem; padding:0.32rem 0.55rem; border-radius:999px; background:rgba(255, 255, 255, 0.05); border:1px solid rgba(230, 245, 237, 0.08); color:#ecf7f2; font-size:0.72rem; font-weight:600; }
    .commodity-matrix-shell { overflow:auto; border-radius:22px; border:1px solid rgba(230, 245, 237, 0.08); background:rgba(4, 10, 8, 0.22); scrollbar-gutter:stable both-edges; }
    .commodity-matrix-table { width:100%; min-width:980px; border-collapse:separate; border-spacing:0; }
    .commodity-matrix-table thead th { position:sticky; top:0; z-index:3; background:rgba(13, 23, 20, 0.95); color:#f6fbf8; font-size:0.76rem; font-weight:700; white-space:nowrap; text-align:right; border-bottom:1px solid rgba(230, 245, 237, 0.08); padding:0.62rem 0.7rem; }
    .commodity-matrix-table thead th:first-child { left:0; z-index:4; text-align:left; min-width:220px; box-shadow:12px 0 24px rgba(5, 10, 9, 0.18); }
    .commodity-matrix-table tbody td { padding:0.58rem 0.7rem; border-bottom:1px solid rgba(230, 245, 237, 0.05); text-align:right; color:#eaf5f1; white-space:nowrap; font-variant-numeric:tabular-nums; font-size:0.8rem; }
    .commodity-matrix-table tbody tr:nth-child(even) td { background:rgba(255, 255, 255, 0.02); }
    .commodity-matrix-table tbody td:first-child { position:sticky; left:0; z-index:2; text-align:left; min-width:220px; background:rgba(11, 19, 17, 0.96); box-shadow:12px 0 24px rgba(5, 10, 9, 0.14); }
    .commodity-matrix-table tbody tr.level-region td { background:rgba(94, 130, 107, 0.18); font-weight:800; }
    .commodity-matrix-table tbody tr.level-province td { background:rgba(169, 197, 151, 0.12); font-weight:700; }
    .commodity-matrix-table tbody tr.level-municipality td { color:rgba(234, 245, 241, 0.88); }
    .location-cell { display:flex; align-items:center; gap:0.5rem; min-width:0; }
    .location-toggle { width:22px; height:22px; border-radius:8px; border:1px solid rgba(230, 245, 237, 0.08); background:rgba(255, 255, 255, 0.04); color:#ecf7f2; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; font-size:0.72rem; }
    .location-toggle.is-hidden { visibility:hidden; }
    .location-label { display:inline-flex; align-items:center; gap:0.6rem; min-width:0; }
    .location-label .dot { width:10px; height:10px; border-radius:999px; background:#73d39d; flex-shrink:0; }
    .location-label span { overflow:hidden; text-overflow:ellipsis; }
    .level-region .location-label .dot { background:#d5e38c; }
    .level-province .location-label .dot { background:#9ed3aa; }
    .level-municipality .location-label .dot { background:#6caecf; }
    .commodity-empty { padding:0.8rem 0.9rem; border-radius:16px; background:rgba(233, 177, 81, 0.12); border:1px solid rgba(233, 177, 81, 0.16); color:#f0e6c8; margin-bottom:0.75rem; font-size:0.84rem; }
    .commodity-empty strong { display:block; margin-bottom:0.25rem; color:#fbf5e2; }
    .commodity-table-meta { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:0.65rem; margin-bottom:0.8rem; color:var(--soft-ink); font-size:0.78rem; }
    .commodity-table-meta-item { display:flex; align-items:center; gap:0.45rem; min-height:44px; padding:0.7rem 0.8rem; border-radius:16px; background:rgba(255, 255, 255, 0.035); border:1px solid rgba(230, 245, 237, 0.06); }
    .commodity-table-meta-item strong { color:#f4fcf8; font-size:0.74rem; letter-spacing:0.04em; text-transform:uppercase; }
    .commodity-table-meta-item span:last-child { color:var(--soft-ink); }
    .commodity-density-compact .commodity-matrix-table thead th, .commodity-density-compact .commodity-matrix-table tbody td { padding-top:0.42rem; padding-bottom:0.42rem; font-size:0.75rem; }
    @media (max-width:1280px) { .commodity-summary-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } .commodity-insights { grid-template-columns:1fr; } }
    @media (max-width:1100px) { .commodity-layout { grid-template-columns:1fr; } .commodity-sidebar { position:static; } .commodity-toolbar { grid-template-columns:1fr; } .commodity-table-meta { grid-template-columns:1fr; } }
    @media (max-width:767px) { .commodity-hero-grid { grid-template-columns:1fr; } .commodity-hero-logo, .commodity-hero-icon { width:72px; height:72px; } .commodity-summary-grid { grid-template-columns:1fr; } .commodity-sidebar { padding:0.75rem; border-radius:22px; } .commodity-sidebar-head { margin-bottom:0.55rem; } .commodity-sidebar-head h2 { font-size:0.92rem; } .commodity-sidebar-head p { font-size:0.74rem; } .commodity-filter-block + .commodity-filter-block { margin-top:0.6rem; } .commodity-section-label { font-size:0.66rem; margin-bottom:0.22rem; } .commodity-commodity-list { max-height:168px; gap:0.22rem; } .commodity-option { padding:0.42rem 0.5rem; border-radius:12px; } .commodity-option span { font-size:0.78rem; } .commodity-sidebar-note { margin-top:0.65rem; padding:0.62rem; font-size:0.74rem; } .commodity-filter-actions { gap:0.45rem; margin-top:0.65rem; } .commodity-sidebar .form-select, .commodity-sidebar .form-control, .commodity-sidebar .btn { min-height:42px; font-size:0.86rem; } .commodity-sidebar .btn.btn-sm { min-height:38px; font-size:0.8rem; } .commodity-toolbar-group, .commodity-toolbar { width:100%; } .commodity-toolbar-group .form-control, .commodity-toolbar-group .btn { width:100%; } .commodity-toolbar-group .btn { min-width:0; } }
</style>
@endsection

@section('content')
<div class="commodity-page">
    <section class="commodity-hero">
        <div class="commodity-hero-grid">
            <div class="commodity-hero-logo">
                <i class="fas fa-leaf" style="font-size:2.4rem;color:#1f5a2f;"></i>
            </div>
            <div>
                <span class="commodity-kicker"><i class="fas fa-seedling"></i> Upgraded Commodity Workspace</span>
                <h1>DA-RSBSA Basic Commodity Statistics</h1>
                <p>Modernized from the old matrix report into a cleaner operations screen with live Region 10 location filters, export-ready tables, searchable commodity selection, and a hierarchy view designed for daily monitoring.</p>
            </div>
            <div class="commodity-hero-icon">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </section>

    <div class="commodity-alert" id="commodityDataAlert" @if($initialPayload['meta']['empty_message'] === null) style="display:none" @endif>
        <i class="fas fa-circle-info"></i>
        <div>
            <strong id="commodityAlertTitle">Commodity workspace status.</strong>
            <span id="commodityAlertText">{{ $initialPayload['meta']['empty_message'] }}</span>
        </div>
    </div>

    <div class="commodity-layout">
        <aside class="commodity-sidebar">
            <div class="commodity-sidebar-head">
                <div>
                    <h2>Filters</h2>
                    <p>Refine the matrix by area and commodity.</p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-light" id="resetCommodityFiltersBtn">
                    <i class="fas fa-rotate-left"></i>
                </button>
            </div>

            <div class="commodity-filter-block">
                <label class="commodity-section-label" for="commodityRegion">Region</label>
                <select class="form-select" id="commodityRegion">
                    <option value="RFO X">RFO X</option>
                </select>
            </div>

            <div class="commodity-filter-block">
                <label class="commodity-section-label" for="commodityProvince">Province</label>
                <select class="form-select" id="commodityProvince"></select>
            </div>

            <div class="commodity-filter-block">
                <label class="commodity-section-label" for="commodityMunicipality">Municipality</label>
                <select class="form-select" id="commodityMunicipality"></select>
            </div>

            <div class="commodity-filter-block">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="commodity-section-label mb-0" for="commoditySearchInput">Commodity</label>
                    <small class="text-muted" id="commoditySelectionCount">0 selected</small>
                </div>
                <input type="search" class="form-control mb-3" id="commoditySearchInput" placeholder="Search commodity">
                <div class="commodity-filter-actions">
                    <button type="button" class="btn btn-outline-light btn-sm" id="selectAllCommoditiesBtn">Select All</button>
                    <button type="button" class="btn btn-outline-light btn-sm" id="clearCommoditiesBtn">Clear</button>
                </div>
                <div class="commodity-commodity-list mt-3" id="commodityList"></div>
            </div>

            <div class="commodity-filter-actions">
                <button type="button" class="btn btn-primary" id="applyCommodityFiltersBtn">
                    <i class="fas fa-filter me-1"></i> Apply
                </button>
                <a class="btn btn-outline-light" id="exportCommodityCsvBtn">
                    <i class="fas fa-file-csv me-1"></i> Export
                </a>
            </div>

            <div class="commodity-sidebar-note">
                The matrix is already grouped by region, province, and municipality. Once future uploads include commodity columns, this screen will immediately surface real commodity counts without needing another redesign.
            </div>
        </aside>

        <div class="commodity-main">
            <section class="commodity-summary-grid">
                <article class="commodity-stat">
                    <span class="commodity-stat-label">Total Registry</span>
                    <span class="commodity-stat-value" id="summaryTotalRegistry">0</span>
                    <div class="commodity-stat-meta">Beneficiaries currently inside the selected scope.</div>
                </article>
                <article class="commodity-stat">
                    <span class="commodity-stat-label">Commodity-Tagged Records</span>
                    <span class="commodity-stat-value" id="summaryCommodityTagged">0</span>
                    <div class="commodity-stat-meta">Records already carrying commodity values from import.</div>
                </article>
                <article class="commodity-stat">
                    <span class="commodity-stat-label">Active Municipalities</span>
                    <span class="commodity-stat-value" id="summaryActiveMunicipalities">0</span>
                    <div class="commodity-stat-meta">Municipalities represented in the filtered registry.</div>
                </article>
                <article class="commodity-stat">
                    <span class="commodity-stat-label">Tracked Commodities</span>
                    <span class="commodity-stat-value" id="summaryTrackedCommodities">0</span>
                    <div class="commodity-stat-meta">Selected commodities with imported values in the current scope.</div>
                </article>
            </section>

            <section class="commodity-insights">
                <div class="commodity-panel">
                    <div class="commodity-panel-head">
                        <div>
                            <h2>Commodity Ranking</h2>
                            <p>Top selected commodities based on imported commodity values.</p>
                        </div>
                    </div>
                    <div class="commodity-chart-wrap">
                        <canvas id="topCommodityChart"></canvas>
                    </div>
                </div>

                <div class="commodity-panel">
                    <div class="commodity-panel-head">
                        <div>
                            <h2>Workspace Status</h2>
                            <p>Operational readiness of the upgraded page.</p>
                        </div>
                    </div>
                    <div class="commodity-status-list">
                        <div class="commodity-status-item">
                            <div>
                                <strong>UI Upgrade</strong>
                                <small>Modernized from the old matrix report layout.</small>
                            </div>
                            <span class="commodity-badge is-ready">Ready</span>
                        </div>
                        <div class="commodity-status-item">
                            <div>
                                <strong>Live Location Filters</strong>
                                <small>Region, province, and municipality filters are active.</small>
                            </div>
                            <span class="commodity-badge is-live">Live</span>
                        </div>
                        <div class="commodity-status-item">
                            <div>
                                <strong>Commodity Import Data</strong>
                                <small id="commodityStatusText">Waiting for commodity columns in future uploads.</small>
                            </div>
                            <span class="commodity-badge is-waiting" id="commodityStatusBadge">Waiting</span>
                        </div>
                        <div class="commodity-status-item">
                            <div>
                                <strong>Export Matrix</strong>
                                <small>Exports visible matrix rows to CSV for reporting.</small>
                            </div>
                            <span class="commodity-badge is-ready">Ready</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="commodity-matrix-panel commodity-panel" id="commodityMatrixPanel">
                <div class="commodity-panel-head">
                    <div>
                        <h2>Commodity Matrix</h2>
                        <p>Hierarchy table inspired by the old system, rebuilt with cleaner spacing, sticky columns, and faster filtering.</p>
                    </div>
                </div>

                <div class="commodity-toolbar">
                    <div class="commodity-toolbar-group">
                        <input type="search" class="form-control" id="matrixLocationSearch" placeholder="Search province or municipality">
                        <button type="button" class="btn btn-outline-light" id="expandAllRowsBtn">
                            <i class="fas fa-up-right-and-down-left-from-center me-1"></i> Expand
                        </button>
                        <button type="button" class="btn btn-outline-light" id="collapseAllRowsBtn">
                            <i class="fas fa-compress me-1"></i> Collapse
                        </button>
                    </div>
                    <div class="commodity-toolbar-group">
                        <button type="button" class="btn btn-outline-light" id="densityToggleBtn">
                            <i class="fas fa-grip-lines me-1"></i> Compact
                        </button>
                    </div>
                </div>

                <div class="commodity-chip-list mb-3" id="selectedCommodityChips"></div>

                <div class="commodity-empty" id="commodityEmptyState" @if($initialPayload['meta']['empty_message'] === null) style="display:none" @endif>
                    <strong id="commodityEmptyTitle">Preparing commodity matrix.</strong>
                    <span id="commodityEmptyText">{{ $initialPayload['meta']['empty_message'] }}</span>
                </div>

                <div class="commodity-table-meta">
                    <div class="commodity-table-meta-item">
                        <strong>Rows</strong>
                        <span id="matrixRowSummary">Showing 0 rows</span>
                    </div>
                    <div class="commodity-table-meta-item">
                        <strong>Scope</strong>
                        <span id="matrixScopeSummary">Region 10</span>
                    </div>
                    <div class="commodity-table-meta-item">
                        <strong>View</strong>
                        <span id="matrixPageSummary">10-row scroll</span>
                    </div>
                </div>

                <div class="commodity-matrix-shell" id="commodityMatrixShell">
                    <table class="commodity-matrix-table">
                        <thead id="commodityMatrixHead"></thead>
                        <tbody id="commodityMatrixBody"></tbody>
                    </table>
                </div>

            </section>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const commodityEndpoints = {
        data: @json(route('rsbsa.commodity-statistics.data')),
        exportCsv: @json(route('rsbsa.commodity-statistics.export.csv')),
    };
    const commodityDefaults = @json($initialFilters);
    const commodityCatalog = @json($commodityCatalog);
    let commodityPayload = @json($initialPayload);
    let commodityState = {
        region: commodityDefaults.region || 'RFO X',
        province: commodityDefaults.province || '',
        municipality: commodityDefaults.municipality || '',
        commodities: [...(commodityDefaults.commodities || [])],
        commoditySearch: '',
        locationSearch: '',
        compact: true,
        perPage: 10,
    };
    const commodityElements = {
        region: document.getElementById('commodityRegion'),
        province: document.getElementById('commodityProvince'),
        municipality: document.getElementById('commodityMunicipality'),
        commoditySearchInput: document.getElementById('commoditySearchInput'),
        commodityList: document.getElementById('commodityList'),
        commoditySelectionCount: document.getElementById('commoditySelectionCount'),
        applyBtn: document.getElementById('applyCommodityFiltersBtn'),
        resetBtn: document.getElementById('resetCommodityFiltersBtn'),
        exportBtn: document.getElementById('exportCommodityCsvBtn'),
        selectAllBtn: document.getElementById('selectAllCommoditiesBtn'),
        clearBtn: document.getElementById('clearCommoditiesBtn'),
        selectedCommodityChips: document.getElementById('selectedCommodityChips'),
        matrixLocationSearch: document.getElementById('matrixLocationSearch'),
        matrixPanel: document.getElementById('commodityMatrixPanel'),
        matrixShell: document.getElementById('commodityMatrixShell'),
        matrixHead: document.getElementById('commodityMatrixHead'),
        matrixBody: document.getElementById('commodityMatrixBody'),
        rowSummary: document.getElementById('matrixRowSummary'),
        scopeSummary: document.getElementById('matrixScopeSummary'),
        pageSummary: document.getElementById('matrixPageSummary'),
        expandAllBtn: document.getElementById('expandAllRowsBtn'),
        collapseAllBtn: document.getElementById('collapseAllRowsBtn'),
        densityToggleBtn: document.getElementById('densityToggleBtn'),
        dataAlert: document.getElementById('commodityDataAlert'),
        dataAlertTitle: document.getElementById('commodityAlertTitle'),
        dataAlertText: document.getElementById('commodityAlertText'),
        emptyState: document.getElementById('commodityEmptyState'),
        emptyTitle: document.getElementById('commodityEmptyTitle'),
        emptyText: document.getElementById('commodityEmptyText'),
        totalRegistry: document.getElementById('summaryTotalRegistry'),
        commodityTagged: document.getElementById('summaryCommodityTagged'),
        activeMunicipalities: document.getElementById('summaryActiveMunicipalities'),
        trackedCommodities: document.getElementById('summaryTrackedCommodities'),
        commodityStatusText: document.getElementById('commodityStatusText'),
        commodityStatusBadge: document.getElementById('commodityStatusBadge'),
    };
    const commodityFormatter = new Intl.NumberFormat('en-US');
    let topCommodityChart;
    let expandedRows = new Set(['region:rfo-x']);
    let commodityRefreshRequest = 0;

    function commodityChartTheme() {
        const styles = getComputedStyle(document.documentElement);
        return {
            text: styles.getPropertyValue('--ink').trim() || '#eef7f2',
            muted: styles.getPropertyValue('--muted').trim() || '#8ca29a',
            grid: 'rgba(233,246,241,.09)',
            tooltipBg: 'rgba(7,14,12,.94)',
            tooltipBorder: 'rgba(124,224,191,.18)',
        };
    }

    function numberDisplay(value) {
        return commodityFormatter.format(Number(value || 0));
    }

    function renderSelectOptions(select, options, placeholder, selectedValue = '') {
        const rows = [`<option value="">${placeholder}</option>`];
        options.forEach((option) => {
            const name = option.name || option.label || option;
            rows.push(`<option value="${name}" ${name === selectedValue ? 'selected' : ''}>${name}</option>`);
        });
        select.innerHTML = rows.join('');
    }

    function updateLocationFiltersFromPayload() {
        renderSelectOptions(commodityElements.province, commodityPayload.filters.province_options || [], 'All Provinces', commodityState.province);
        renderSelectOptions(commodityElements.municipality, commodityPayload.filters.municipality_options || [], 'All Municipalities', commodityState.municipality);
        commodityElements.region.value = commodityState.region;
        commodityElements.municipality.disabled = !commodityState.province || (commodityPayload.filters.municipality_options || []).length === 0;
    }

    function resetMunicipalityFilter(placeholder = 'All Municipalities') {
        commodityState.municipality = '';
        renderSelectOptions(commodityElements.municipality, [], placeholder, '');
        commodityElements.municipality.disabled = true;
    }

    function renderCommodityOptions() {
        const needle = commodityState.commoditySearch.trim().toLowerCase();
        const items = commodityCatalog.filter((commodity) => !needle || commodity.label.toLowerCase().includes(needle));
        commodityElements.commodityList.innerHTML = items.map((commodity) => `
            <label class="commodity-option">
                <input type="checkbox" value="${commodity.key}" ${commodityState.commodities.includes(commodity.key) ? 'checked' : ''}>
                <span>${commodity.label}</span>
            </label>
        `).join('') || '<div class="text-muted small px-2">No commodities matched your search.</div>';
        commodityElements.commoditySelectionCount.textContent = `${commodityState.commodities.length} selected`;
    }

    function renderSelectedCommodityChips() {
        const selected = commodityPayload.selected_commodities || [];
        commodityElements.selectedCommodityChips.innerHTML = selected.map((commodity) => `
            <span class="commodity-chip"><i class="fas fa-seedling"></i> ${commodity.label}</span>
        `).join('');
    }

    function updateSummaryCards() {
        const summary = commodityPayload.summary || {};
        const meta = commodityPayload.meta || {};
        const isLoading = Boolean(meta.is_loading);
        const isError = Boolean(meta.is_error);
        const waitingForData = !isLoading && !isError && !meta.has_commodity_data;
        const showStatusMessage = isLoading || isError || waitingForData;
        commodityElements.totalRegistry.textContent = numberDisplay(summary.total_registry);
        commodityElements.commodityTagged.textContent = numberDisplay(summary.commodity_tagged_records);
        commodityElements.activeMunicipalities.textContent = numberDisplay(summary.active_municipalities);
        commodityElements.trackedCommodities.textContent = numberDisplay(summary.tracked_commodities);

        commodityElements.dataAlert.style.display = showStatusMessage ? '' : 'none';
        commodityElements.emptyState.style.display = showStatusMessage ? '' : 'none';
        commodityElements.dataAlertTitle.textContent = isLoading
            ? 'Loading commodity statistics.'
            : isError
                ? 'Commodity data could not load.'
                : 'Commodity import pipeline is ready.';
        commodityElements.emptyTitle.textContent = isLoading
            ? 'Preparing commodity matrix.'
            : isError
                ? 'Unable to refresh the matrix.'
                : 'Commodity-ready screen, waiting for imported values.';
        commodityElements.dataAlertText.textContent = meta.empty_message || '';
        commodityElements.emptyText.textContent = meta.empty_message || '';
        commodityElements.commodityStatusText.textContent = isLoading
            ? 'Loading commodity totals in the background.'
            : isError
                ? 'The latest commodity request failed. Try Apply again.'
                : waitingForData
                    ? 'Waiting for commodity columns in future uploads.'
                    : 'Commodity values are already present in imported registry data.';
        commodityElements.commodityStatusBadge.textContent = isLoading ? 'Loading' : isError ? 'Retry' : waitingForData ? 'Waiting' : 'Live';
        commodityElements.commodityStatusBadge.className = `commodity-badge ${isLoading ? 'is-loading' : isError ? 'is-error' : waitingForData ? 'is-waiting' : 'is-live'}`;
        commodityElements.scopeSummary.textContent = `${commodityState.province || 'All Provinces'}${commodityState.municipality ? ' / ' + commodityState.municipality : ''}`;
    }

    function buildTopCommodityChart() {
        const theme = commodityChartTheme();
        const payload = commodityPayload.charts?.top_commodities || { labels: [], data: [] };
        if (topCommodityChart) topCommodityChart.destroy();
        topCommodityChart = new Chart(document.getElementById('topCommodityChart'), {
            type: 'bar',
            data: {
                labels: payload.labels,
                datasets: [{
                    data: payload.data,
                    backgroundColor: ['rgba(116, 216, 159, 0.92)', 'rgba(214, 224, 132, 0.92)', 'rgba(123, 186, 225, 0.92)', 'rgba(236, 170, 111, 0.92)', 'rgba(168, 205, 122, 0.92)', 'rgba(239, 211, 138, 0.92)', 'rgba(143, 204, 188, 0.92)'],
                    borderRadius: 12,
                    borderSkipped: false,
                    maxBarThickness: 24,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 650, easing: 'easeOutQuart' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: theme.tooltipBg,
                        borderColor: theme.tooltipBorder,
                        borderWidth: 1,
                        titleColor: '#f9fdfb',
                        bodyColor: '#d9eee5',
                        padding: 12,
                        callbacks: { label: (context) => ` ${numberDisplay(context.parsed.x)}` }
                    }
                },
                scales: {
                    y: { ticks: { color: theme.text, font: { size: 11, weight: '700' } }, grid: { display: false }, border: { display: false } },
                    x: { beginAtZero: true, ticks: { color: theme.muted, callback: (value) => numberDisplay(value) }, grid: { color: theme.grid, drawBorder: false }, border: { display: false } }
                }
            }
        });
    }

    function rowHasChildren(rowId) {
        return (commodityPayload.table?.rows || []).some((row) => row.parent_id === rowId);
    }

    function rowMatchesSearch(row) {
        const search = commodityState.locationSearch.trim().toLowerCase();
        if (!search) return true;
        return [row.location_label, row.province, row.municipality].filter(Boolean).some((value) => value.toLowerCase().includes(search));
    }

    function rowVisible(row) {
        if (!rowMatchesSearch(row)) return false;
        let currentParent = row.parent_id;
        while (currentParent) {
            if (!expandedRows.has(currentParent)) return false;
            const parent = (commodityPayload.table?.rows || []).find((candidate) => candidate.id === currentParent);
            currentParent = parent?.parent_id || null;
        }
        return true;
    }

    function visibleMatrixRows() {
        return (commodityPayload.table?.rows || []).filter(rowVisible);
    }

    function updateMatrixShellHeight() {
        const rows = Array.from(commodityElements.matrixBody.querySelectorAll('tr')).filter((row) => !row.querySelector('td[colspan]'));
        const headerRow = commodityElements.matrixHead.querySelector('tr');

        if (!rows.length || !headerRow) {
            commodityElements.matrixShell.style.maxHeight = '';
            return;
        }

        const visibleRows = rows.slice(0, commodityState.perPage);
        const headerHeight = headerRow.getBoundingClientRect().height;
        const rowsHeight = visibleRows.reduce((total, row) => total + row.getBoundingClientRect().height, 0);
        commodityElements.matrixShell.style.maxHeight = `${Math.ceil(headerHeight + rowsHeight + 4)}px`;
    }

    function renderMatrixTable() {
        const columns = commodityPayload.table?.columns || [];
        const rows = commodityPayload.table?.rows || [];
        const visibleRows = visibleMatrixRows();
        commodityElements.matrixHead.innerHTML = `<tr><th>Region / Province / Municipality</th>${columns.map((column) => `<th>${column.label}</th>`).join('')}<th>Selected Total</th></tr>`;
        commodityElements.matrixBody.innerHTML = visibleRows.map((row) => {
            const indent = row.level === 'region' ? 0 : row.level === 'province' ? 18 : 38;
            const hasChildren = rowHasChildren(row.id);
            const isExpanded = expandedRows.has(row.id);
            return `
                <tr class="level-${row.level}" data-row-id="${row.id}">
                    <td>
                        <div class="location-cell" style="padding-left:${indent}px">
                            <button type="button" class="location-toggle ${hasChildren ? '' : 'is-hidden'}" data-toggle-row="${row.id}">
                                <i class="fas ${isExpanded ? 'fa-chevron-down' : 'fa-chevron-right'}"></i>
                            </button>
                            <div class="location-label">
                                <span class="dot"></span>
                                <span>${row.location_label}</span>
                            </div>
                        </div>
                    </td>
                    ${columns.map((column) => `<td>${numberDisplay(row.values[column.key] || 0)}</td>`).join('')}
                    <td><strong>${numberDisplay(row.total)}</strong></td>
                </tr>`;
        }).join('') || `<tr><td colspan="${columns.length + 2}" class="text-center text-muted py-4">${commodityPayload.meta?.is_loading ? 'Loading commodity statistics...' : 'No rows matched your current filters.'}</td></tr>`;
        commodityElements.rowSummary.textContent = visibleRows.length
            ? `Showing ${Math.min(commodityState.perPage, visibleRows.length)} rows at a time from ${visibleRows.length} visible rows`
            : `Showing 0 of ${rows.length} hierarchy rows`;
        commodityElements.pageSummary.textContent = `${commodityState.perPage}-row scroll`;
        commodityElements.matrixPanel.classList.toggle('commodity-density-compact', commodityState.compact);
        updateMatrixShellHeight();
        commodityElements.matrixShell.scrollTop = 0;
    }

    function syncExpandedRows() {
        const provinceRows = (commodityPayload.table?.rows || []).filter((row) => row.level === 'province');
        expandedRows = new Set(['region:rfo-x']);
        provinceRows.forEach((row) => expandedRows.add(row.id));
    }

    async function fetchCommodityPayload() {
        const params = new URLSearchParams();
        params.set('region', commodityState.region);
        if (commodityState.province) params.set('province', commodityState.province);
        if (commodityState.municipality) params.set('municipality', commodityState.municipality);
        commodityState.commodities.forEach((key) => params.append('commodities[]', key));
        const response = await fetch(`${commodityEndpoints.data}?${params.toString()}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error('Failed to load commodity statistics.');
        return response.json();
    }

    async function refreshCommodityWorkspace() {
        const requestId = ++commodityRefreshRequest;
        commodityPayload = {
            ...commodityPayload,
            meta: {
                ...(commodityPayload.meta || {}),
                is_loading: true,
                is_error: false,
                empty_message: 'Loading commodity statistics...',
            },
        };
        updateSummaryCards();
        renderMatrixTable();
        commodityElements.applyBtn.disabled = true;
        commodityElements.applyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading';
        try {
            const nextPayload = await fetchCommodityPayload();
            if (requestId !== commodityRefreshRequest) {
                return;
            }
            commodityPayload = nextPayload;
            updateLocationFiltersFromPayload();
            updateSummaryCards();
            renderSelectedCommodityChips();
            syncExpandedRows();
            renderMatrixTable();
            buildTopCommodityChart();
        } catch (error) {
            console.error(error);
            if (requestId === commodityRefreshRequest) {
                commodityPayload = {
                    ...commodityPayload,
                    meta: {
                        ...(commodityPayload.meta || {}),
                        is_loading: false,
                        is_error: true,
                        empty_message: 'Unable to load commodity statistics. Please try Apply again.',
                    },
                };
                updateSummaryCards();
                renderMatrixTable();
            }
        } finally {
            commodityElements.applyBtn.disabled = false;
            commodityElements.applyBtn.innerHTML = '<i class="fas fa-filter me-1"></i> Apply';
        }
    }

    function ensureCommoditySelection() {
        if (commodityState.commodities.length !== 0) {
            return;
        }

        commodityState.commodities = commodityCatalog.slice(0, 7).map((commodity) => commodity.key);
        renderCommodityOptions();
    }

    async function applyCommodityFilters() {
        ensureCommoditySelection();
        await refreshCommodityWorkspace();
        updateExportLink();
    }

    function updateExportLink() {
        const params = new URLSearchParams();
        params.set('region', commodityState.region);
        if (commodityState.province) params.set('province', commodityState.province);
        if (commodityState.municipality) params.set('municipality', commodityState.municipality);
        commodityState.commodities.forEach((key) => params.append('commodities[]', key));
        commodityElements.exportBtn.href = `${commodityEndpoints.exportCsv}?${params.toString()}`;
    }

    function bindCommodityEvents() {
        commodityElements.region.addEventListener('change', async () => {
            commodityState.region = commodityElements.region.value || 'RFO X';
            commodityState.province = '';
            resetMunicipalityFilter();
            await applyCommodityFilters();
        });

        commodityElements.province.addEventListener('change', async () => {
            commodityState.province = commodityElements.province.value;
            resetMunicipalityFilter(commodityState.province ? 'Loading municipalities...' : 'All Municipalities');
            await applyCommodityFilters();
        });

        commodityElements.municipality.addEventListener('change', async () => {
            commodityState.municipality = commodityElements.municipality.value;
            await applyCommodityFilters();
        });

        commodityElements.commoditySearchInput.addEventListener('input', (event) => {
            commodityState.commoditySearch = event.target.value;
            renderCommodityOptions();
        });

        commodityElements.commodityList.addEventListener('change', (event) => {
            if (!event.target.matches('input[type="checkbox"]')) return;
            const key = event.target.value;
            if (event.target.checked) {
                if (!commodityState.commodities.includes(key)) commodityState.commodities.push(key);
            } else {
                commodityState.commodities = commodityState.commodities.filter((item) => item !== key);
            }
            commodityElements.commoditySelectionCount.textContent = `${commodityState.commodities.length} selected`;
        });

        commodityElements.selectAllBtn.addEventListener('click', () => {
            commodityState.commodities = commodityCatalog.map((commodity) => commodity.key);
            renderCommodityOptions();
        });

        commodityElements.clearBtn.addEventListener('click', () => {
            commodityState.commodities = [];
            renderCommodityOptions();
        });

        commodityElements.applyBtn.addEventListener('click', applyCommodityFilters);

        commodityElements.resetBtn.addEventListener('click', async () => {
            commodityState = {
                region: commodityDefaults.region || 'RFO X',
                province: '',
                municipality: '',
                commodities: [...(commodityDefaults.commodities || [])],
                commoditySearch: '',
                locationSearch: '',
                compact: true,
                perPage: 10,
            };
        commodityElements.commoditySearchInput.value = '';
        commodityElements.matrixLocationSearch.value = '';
            commodityElements.densityToggleBtn.innerHTML = '<i class="fas fa-table-cells-large me-1"></i> Comfortable';
            renderCommodityOptions();
            await refreshCommodityWorkspace();
            updateExportLink();
        });

        commodityElements.matrixLocationSearch.addEventListener('input', (event) => {
            commodityState.locationSearch = event.target.value;
            renderMatrixTable();
        });

        commodityElements.matrixBody.addEventListener('click', (event) => {
            const button = event.target.closest('[data-toggle-row]');
            if (!button) return;
            const rowId = button.dataset.toggleRow;
            if (expandedRows.has(rowId)) expandedRows.delete(rowId);
            else expandedRows.add(rowId);
            renderMatrixTable();
        });

        commodityElements.expandAllBtn.addEventListener('click', () => {
            expandedRows = new Set((commodityPayload.table?.rows || []).map((row) => row.id));
            renderMatrixTable();
        });

        commodityElements.collapseAllBtn.addEventListener('click', () => {
            expandedRows = new Set(['region:rfo-x']);
            renderMatrixTable();
        });

        commodityElements.densityToggleBtn.addEventListener('click', () => {
            commodityState.compact = !commodityState.compact;
            commodityElements.densityToggleBtn.innerHTML = commodityState.compact ? '<i class="fas fa-table-cells-large me-1"></i> Comfortable' : '<i class="fas fa-grip-lines me-1"></i> Compact';
            renderMatrixTable();
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateLocationFiltersFromPayload();
        renderCommodityOptions();
        renderSelectedCommodityChips();
        updateSummaryCards();
        syncExpandedRows();
        renderMatrixTable();
        buildTopCommodityChart();
        updateExportLink();
        commodityElements.densityToggleBtn.innerHTML = '<i class="fas fa-table-cells-large me-1"></i> Comfortable';
        bindCommodityEvents();
        refreshCommodityWorkspace().then(updateExportLink);
    });

    window.addEventListener('rsbsa:theme-change', () => {
        buildTopCommodityChart();
        renderMatrixTable();
    });

    window.addEventListener('resize', () => {
        updateMatrixShellHeight();
    });
</script>
@endsection
