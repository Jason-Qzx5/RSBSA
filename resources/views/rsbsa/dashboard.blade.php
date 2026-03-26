@extends('layouts.app')

@section('title', 'Dashboard - RSBSA Statistical Monitoring System')

@section('content')
<div class="dashboard-page">
    <section class="analytics-banner">
        <div>
            <div class="analytics-breadcrumb">Dashboard <span>/</span> Analytics</div>
            <h1>Analytics</h1>
            <p>Track farmer registrations through a glass-style monitoring workspace with live geographic filters, dark-grid charts, and registry records tuned for daily regional operations.</p>
        </div>
        <div class="analytics-toolbar">
            <a href="{{ route('rsbsa.export.csv') }}" class="btn btn-outline-light glass-action-btn" id="exportCsvBtn">
                <i class="fas fa-file-csv"></i>
                <span>Export CSV</span>
            </a>
            <a href="{{ route('rsbsa.export.excel') }}" class="btn btn-success glass-action-btn" id="exportExcelBtn">
                <i class="fas fa-file-excel"></i>
                <span>Export Excel</span>
            </a>
        </div>
    </section>

    <section class="metrics-grid">
        <article class="metric-card metric-card-teal">
            <div>
                <span class="metric-label">Page Views</span>
                <h2 id="totalRegistered">0</h2>
                <span class="metric-pill metric-pill-positive"><i class="fas fa-arrow-trend-up"></i> Registry count</span>
            </div>
            <div class="metric-icon-shell">
                <i class="fas fa-users"></i>
            </div>
        </article>
        <article class="metric-card metric-card-glass">
            <div>
                <span class="metric-label">Unique Visitors</span>
                <h2 id="totalFarmers">0</h2>
                <span class="metric-pill metric-pill-positive"><i class="fas fa-arrow-trend-up"></i> Farmer records</span>
            </div>
            <div class="metric-icon-shell metric-icon-gold">
                <i class="fas fa-tractor"></i>
            </div>
        </article>
        <article class="metric-card metric-card-coral">
            <div>
                <span class="metric-label">Bounce Rate</span>
                <h2 id="totalFisherfolk">0</h2>
                <span class="metric-pill metric-pill-warm"><i class="fas fa-wave-square"></i> Fisherfolk</span>
            </div>
            <div class="metric-icon-shell metric-icon-coral">
                <i class="fas fa-fish"></i>
            </div>
        </article>
        <article class="metric-card metric-card-emerald">
            <div>
                <span class="metric-label">Avg. Session</span>
                <h2 id="total4Ps">0</h2>
                <span class="metric-pill metric-pill-positive"><i class="fas fa-heart"></i> 4Ps records</span>
            </div>
            <div class="metric-icon-shell metric-icon-green">
                <i class="fas fa-hand-holding-heart"></i>
            </div>
        </article>
    </section>

    <section class="filter-section dashboard-panel dashboard-filter-panel">
        <div class="dashboard-section-head">
            <div>
                <span class="section-overline">Smart Controls</span>
                <h3><i class="fas fa-filter me-2"></i>Advanced Filters</h3>
                <p>Refine the dashboard by location, livelihood, category, and quick record search.</p>
            </div>
            <div class="dashboard-section-actions">
                <button type="button" class="btn btn-success glass-action-btn" id="applyFiltersBtn">
                    <i class="fas fa-floppy-disk"></i>
                    <span>Save Filters</span>
                </button>
                <button type="button" class="btn btn-outline-light glass-action-btn" id="resetFiltersBtn">
                    <i class="fas fa-rotate-left"></i>
                    <span>Reset Filters</span>
                </button>
            </div>
        </div>

        <form id="filterForm" class="row g-3">
            <div class="col-xxl col-lg-4 col-md-6">
                <label class="form-label">Province</label>
                <select class="form-select" id="province" name="province">
                    <option value="">All Region 10 Provinces</option>
                    @foreach($provinces as $province)
                        <option value="{{ $province['name'] }}">{{ $province['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xxl col-lg-4 col-md-6">
                <label class="form-label">Municipality</label>
                <select class="form-select" id="municipality" name="municipality" disabled>
                    <option value="">All Municipalities</option>
                </select>
            </div>
            <div class="col-xxl col-lg-4 col-md-6">
                <label class="form-label">Barangay</label>
                <select class="form-select" id="barangay" name="barangay" disabled>
                    <option value="">All Barangays</option>
                </select>
            </div>
            <div class="col-xxl col-lg-4 col-md-6">
                <label class="form-label">Livelihood</label>
                <select class="form-select" id="livelihood" name="livelihood">
                    <option value="">All Livelihoods</option>
                    <option value="Farmer">Farmer</option>
                    <option value="Fisherfolk">Fisherfolk</option>
                    <option value="Farm Worker">Farm Worker</option>
                    <option value="AGRIYOUTH">AGRIYOUTH</option>
                </select>
            </div>
            <div class="col-xxl col-lg-4 col-md-6">
                <label class="form-label">Gender</label>
                <select class="form-select" id="gender" name="gender">
                    <option value="">All Genders</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
            <div class="col-xxl col-lg-4 col-md-6">
                <label class="form-label">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All Categories</option>
                    <option value="4Ps">4Ps</option>
                    <option value="IPs">IPs</option>
                    <option value="PWD">PWD</option>
                    <option value="AGRIYOUTH">AGRIYOUTH</option>
                </select>
            </div>
            <div class="col-xxl-2 col-lg-4 col-md-6">
                <label class="form-label">Search Records</label>
                <input type="search" class="form-control" id="search" name="search" placeholder="Name, RSBSA no, place">
            </div>
        </form>

        <div class="selected-filters-panel d-none" id="selectedFiltersPanel">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="selected-filters-title">Selected Filters</span>
                <div class="d-flex flex-wrap gap-2" id="selectedFiltersList"></div>
            </div>
        </div>
    </section>

    <section class="analytics-grid">
        <div class="row g-4">
            <div class="col-xl-6">
                <div class="card dashboard-panel chart-stage-card">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Traffic Overview</span>
                            <h3>Registered per Province</h3>
                            <p>Daily registration totals grouped by province under the current filter set.</p>
                        </div>
                        <div class="chart-chip-group">
                            <span class="chart-chip">Live Data</span>
                            <span class="chart-chip chart-chip-active">Filtered</span>
                            <span class="chart-chip">Top 12</span>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="province">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-lg">
                            <canvas id="provinceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card dashboard-panel chart-stage-card">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Top Locations</span>
                            <h3>Registered per Municipality</h3>
                            <p>Leading municipalities based on the province selection.</p>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="municipality">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-lg">
                            <canvas id="municipalityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card dashboard-panel chart-stage-card">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Demographics</span>
                            <h3>Sex by Age Bracket</h3>
                            <p>Male and female registrations grouped across age brackets.</p>
                        </div>
                        <div class="chart-chip-group">
                            <button type="button" class="chart-chip sex-age-toggle" data-mode="grouped">Grouped</button>
                            <button type="button" class="chart-chip chart-chip-active sex-age-toggle" data-mode="stacked">Stacked</button>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="sexAge">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-lg">
                            <canvas id="sexByAgeChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card dashboard-panel chart-stage-card d-none" id="barangayChartCard">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Drilldown</span>
                            <h3>Registered per Barangay</h3>
                            <p id="barangayChartContext">Select and save a municipality filter to view barangay results.</p>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="barangay">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-lg">
                            <canvas id="barangayChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-4 col-md-6">
                <div class="card dashboard-panel insight-card">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Composition</span>
                            <h3>Livelihood Distribution</h3>
                            <p>Current registry mix of major livelihoods.</p>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="livelihood">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-sm">
                            <canvas id="livelihoodChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xxl-4 col-md-6">
                <div class="card dashboard-panel insight-card">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Demographics</span>
                            <h3>Gender Distribution</h3>
                            <p>Male and female split across current records.</p>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="gender">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-sm">
                            <canvas id="genderChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xxl-4 col-md-12">
                <div class="card dashboard-panel insight-card">
                    <div class="card-header compact-chart-header">
                        <div>
                            <span class="section-overline">Programs</span>
                            <h3>Category Distribution</h3>
                            <p>Priority beneficiary segments and support markers.</p>
                        </div>
                    </div>
                    <div class="card-body loading-host" data-loading-panel="category">
                        <div class="panel-loading-overlay" data-loading-overlay>
                            <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                            <span>Loading chart...</span>
                        </div>
                        <div class="chart-container chart-container-sm">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="card registry-card dashboard-panel">
        <div class="card-header registry-card-header">
            <div>
                <span class="section-overline">Dataset Explorer</span>
                <h3><i class="fas fa-table me-2"></i>Farmer Registry Dataset</h3>
                <p>Search, sort, and scan the live beneficiary registry with sticky grouped headers.</p>
            </div>
            <div class="registry-toolbar">
                <input type="search" class="form-control form-control-sm" id="registryRsbsaSearch" placeholder="Search RSBSA No">
                <input type="search" class="form-control form-control-sm" id="registryNameSearch" placeholder="Search Name">
                <button type="button" class="btn btn-sm btn-primary" id="searchNameBtn">
                    <i class="fas fa-search"></i> Search
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearSearchBtn">
                    <i class="fas fa-times"></i> Clear
                </button>
                <select class="form-select form-select-sm" id="sortBy">
                    <option value="name">Sort by Name</option>
                    <option value="province">Sort by Province</option>
                    <option value="municipality">Sort by Municipality</option>
                    <option value="barangay">Sort by Barangay</option>
                    <option value="gender">Sort by Gender</option>
                    <option value="livelihood">Sort by Livelihood</option>
                    <option value="created_at">Sort by Created Date</option>
                </select>
                <select class="form-select form-select-sm" id="sortDirection">
                    <option value="asc">Ascending</option>
                    <option value="desc">Descending</option>
                </select>
                <select class="form-select form-select-sm" id="perPage">
                    <option value="10">10 rows</option>
                    <option value="25">25 rows</option>
                    <option value="50">50 rows</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="registry-topline">
                <small>Horizontal scroll is enabled for the full registry dataset.</small>
                <small>Headers stay pinned while you move through the table.</small>
            </div>

            <div class="registry-table-shell loading-host" data-loading-panel="records">
                <div class="panel-loading-overlay" data-loading-overlay>
                    <div class="panel-loading-spinner spinner-border text-success" role="status"></div>
                    <span>Loading records...</span>
                </div>
                <div class="table-responsive">
                    <table class="table registry-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th rowspan="2">RSBSA No</th>
                                <th rowspan="2">First Name</th>
                                <th rowspan="2">Last Name</th>
                                <th rowspan="2">Ext Name</th>
                                <th colspan="3">Farmer Address</th>
                                <th rowspan="2">Birthday</th>
                                <th rowspan="2">Gender</th>
                                <th colspan="7">Registry Flags</th>
                                <th colspan="3">Sector Mirror</th>
                            </tr>
                            <tr>
                                <th>Barangay</th>
                                <th>Municipality</th>
                                <th>Province</th>
                                <th>farmer</th>
                                <th>farmworker</th>
                                <th>fisherfolk</th>
                                <th>IP</th>
                                <th>PWD</th>
                                <th>4Ps</th>
                                <th>AGRIYOUTH</th>
                                <th>FARMER</th>
                                <th>FARMWORKER</th>
                                <th>FISHERFOLK</th>
                            </tr>
                        </thead>
                        <tbody id="recordsTableBody">
                            <tr>
                                <td colspan="19" class="text-center text-muted py-4">Loading records...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="registry-footer">
                <small id="recordsSummary">Preparing records...</small>
                <div class="btn-group" id="paginationControls"></div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('styles')
<style>
.dashboard-page{display:grid;gap:1.5rem}
.analytics-banner{display:flex;justify-content:space-between;align-items:flex-end;gap:1.25rem}
.analytics-breadcrumb{display:flex;align-items:center;gap:.45rem;margin-bottom:.7rem;color:rgba(235,247,241,.62);font-size:.92rem;font-weight:600}
.analytics-breadcrumb span{color:rgba(235,247,241,.34)}
.analytics-banner h1{margin:0;color:#f7fffb;font-size:clamp(2rem,4vw,2.85rem);font-weight:800;letter-spacing:-.03em}
.analytics-banner p{max-width:820px;margin:.7rem 0 0;color:rgba(235,247,241,.62);font-size:1rem}
.analytics-toolbar{display:flex;align-items:center;gap:.8rem;flex-wrap:wrap}
.glass-action-btn{display:inline-flex;align-items:center;gap:.55rem;padding:.82rem 1.1rem;border-radius:16px;border:1px solid rgba(233,246,241,.12);background:rgba(255,255,255,.05);color:#effaf5;box-shadow:0 14px 32px rgba(0,0,0,.14);backdrop-filter:blur(14px)}
.glass-action-btn:hover,.glass-action-btn:focus{transform:translateY(-1px);border-color:rgba(121,225,190,.38);background:rgba(255,255,255,.08);color:#fff}
.dashboard-section-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1.25rem}
.dashboard-section-head h3,.chart-stage-header h3,.compact-chart-header h3,.registry-card-header h3{margin:0;color:#f4fcf8;font-size:1.35rem;font-weight:800;letter-spacing:-.02em}
.dashboard-section-head p,.chart-stage-header p,.compact-chart-header p,.registry-card-header p{margin:.45rem 0 0;color:rgba(235,247,241,.56)}
.section-overline{display:inline-flex;align-items:center;padding:.35rem .72rem;border-radius:999px;background:rgba(121,225,190,.09);border:1px solid rgba(121,225,190,.14);color:#86e8c4;font-size:.72rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-bottom:.7rem}
.dashboard-section-actions{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}
.metrics-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1.2rem}
.metric-card{position:relative;display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;min-height:212px;padding:1.8rem;border-radius:30px;border:1px solid rgba(237,247,242,.1);background:linear-gradient(135deg,rgba(51,67,61,.58),rgba(34,47,43,.42));box-shadow:0 24px 54px rgba(0,0,0,.22);overflow:hidden}
.metric-card::before{content:"";position:absolute;inset:auto -12% -55% auto;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(125,232,199,.18),transparent 65%);pointer-events:none}
.metric-card-teal{background:linear-gradient(135deg,rgba(46,96,92,.84) 0%,rgba(49,66,72,.56) 100%)}
.metric-card-glass{background:linear-gradient(135deg,rgba(44,55,48,.82) 0%,rgba(41,53,47,.56) 100%)}
.metric-card-coral{background:linear-gradient(135deg,rgba(58,63,52,.82) 0%,rgba(54,58,47,.55) 100%)}
.metric-card-emerald{background:linear-gradient(135deg,rgba(41,64,49,.82) 0%,rgba(36,54,43,.55) 100%)}
.metric-label{display:block;margin-bottom:1.05rem;color:rgba(236,247,241,.68);font-size:.95rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.metric-card h2{margin:0;color:#f9fdfb;font-size:clamp(2rem,3vw,3rem);font-weight:800;letter-spacing:-.04em}
.metric-pill{display:inline-flex;align-items:center;gap:.45rem;margin-top:1.35rem;padding:.58rem .95rem;border-radius:999px;font-size:.95rem;font-weight:700}
.metric-pill-positive{background:rgba(44,204,133,.16);color:#43df9d}
.metric-pill-warm{background:rgba(234,141,95,.16);color:#ff9d78}
.metric-icon-shell{display:flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:24px;background:rgba(41,209,156,.12);color:#2ae0aa;font-size:1.9rem;box-shadow:inset 0 1px 0 rgba(255,255,255,.06)}
.metric-icon-gold{background:rgba(222,180,103,.12);color:#eac27e}
.metric-icon-coral{background:rgba(236,142,111,.12);color:#ff9a73}
.metric-icon-green{background:rgba(44,204,133,.12);color:#2fd18d}
.dashboard-filter-panel{padding:1.35rem 1.4rem 1.45rem}
.dashboard-filter-panel .form-select,.dashboard-filter-panel .form-control{color:#000;background-color:#fff}
.dashboard-filter-panel .form-select option{color:#000}
.selected-filters-panel{margin-top:1.1rem;padding:1rem 1.1rem;border:1px solid rgba(124,224,191,.15);border-radius:18px;background:linear-gradient(135deg,rgba(255,255,255,.05),rgba(255,255,255,.03))}
.selected-filters-title{display:inline-flex;align-items:center;color:#7ce0bf;font-size:.98rem;font-weight:800}
.selected-filter-chip{display:inline-flex;align-items:center;padding:.52rem .88rem;border-radius:999px;background:rgba(255,255,255,.06);border:1px solid rgba(230,245,237,.12);color:#ebf8f2;font-size:.88rem;font-weight:600;backdrop-filter:blur(10px)}
.analytics-grid .card{height:100%}
.chart-stage-card .card-body,.compact-chart-card .card-body,.insight-card .card-body{padding-top:.5rem}
.chart-stage-header,.compact-chart-header,.registry-card-header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap}
.chart-chip-group{display:flex;align-items:center;gap:.65rem;flex-wrap:wrap}
.chart-chip{display:inline-flex;align-items:center;padding:.6rem .95rem;border-radius:15px;background:rgba(255,255,255,.04);border:1px solid rgba(230,245,237,.1);color:rgba(235,247,241,.7);font-size:.95rem;font-weight:700}
.chart-chip-active{background:rgba(52,219,161,.14);border-color:rgba(86,235,183,.42);color:#effcf6}
.chart-container{position:relative}
.chart-container-lg{height:230px}
.chart-container-sm{height:230px}
.loading-host{position:relative}
.loading-host.is-loading>:not([data-loading-overlay]){opacity:.22;pointer-events:none;transition:opacity .18s ease}
.panel-loading-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;gap:.7rem;background:rgba(5,12,10,.72);color:#e8f7f1;font-weight:700;z-index:5;opacity:0;visibility:hidden;transition:opacity .18s ease,visibility .18s ease}
.loading-host.is-loading .panel-loading-overlay{opacity:1;visibility:visible}
.panel-loading-spinner{width:1.2rem;height:1.2rem;border-width:.18rem}
.registry-card{padding-bottom:.2rem}
.registry-toolbar{display:flex;align-items:center;gap:.7rem;flex-wrap:wrap}
.registry-toolbar .form-control,.registry-toolbar .form-select{min-width:150px}
#registryRsbsaSearch,#registryNameSearch{width:180px}
.registry-topline,.registry-footer{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;color:rgba(235,247,241,.58)}
.registry-topline{margin-bottom:1rem}
.registry-footer{margin-top:1rem}
.registry-table-shell{border:1px solid rgba(230,245,237,.08);border-radius:22px;overflow:hidden;background:linear-gradient(180deg,rgba(10,20,17,.66),rgba(19,31,27,.6))}
.registry-table{min-width:1880px;border-collapse:separate;border-spacing:0}
.registry-table thead th{position:sticky;background:rgba(11,20,17,.95);color:#d9f4e8;font-size:.76rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid rgba(230,245,237,.1);box-shadow:inset 0 -1px 0 rgba(230,245,237,.08);z-index:4}
.registry-table thead tr:first-child th{top:0}
.registry-table thead tr:last-child th{top:49px;z-index:3}
.registry-table tbody td{white-space:nowrap;vertical-align:middle;border-color:rgba(230,245,237,.08);font-size:.9rem;color:#edf8f3}
.registry-table tbody tr:nth-child(even) td{background:rgba(255,255,255,.025)}
.registry-table tbody tr:hover td{background:rgba(78,213,160,.09)}
.registry-cell-muted{color:rgba(235,247,241,.45)}
.registry-badge{display:inline-flex;align-items:center;justify-content:center;min-width:54px;padding:.38rem .62rem;border-radius:999px;font-size:.72rem;font-weight:800;letter-spacing:.04em;border:1px solid transparent}
.registry-badge.is-on{background:rgba(44,204,133,.13);color:#59e5a7;border-color:rgba(44,204,133,.18)}
.registry-badge.is-off{background:rgba(255,255,255,.04);color:rgba(235,247,241,.56);border-color:rgba(230,245,237,.08)}
.registry-badge.is-mirror-on{background:linear-gradient(135deg,rgba(44,204,133,.14),rgba(92,206,213,.12));color:#8de6cf;border-color:rgba(124,224,191,.2)}
.registry-badge.is-mirror-off{background:rgba(255,255,255,.03);color:rgba(235,247,241,.5);border-color:rgba(230,245,237,.07)}
html[data-theme="dark"] .dashboard-page .btn-outline-light{color:#eefaf5;border-color:rgba(230,245,237,.14)}
html[data-theme="dark"] .dashboard-page .btn-outline-light:hover,html[data-theme="dark"] .dashboard-page .btn-outline-light:focus{color:#fff;border-color:rgba(124,224,191,.38);background:rgba(255,255,255,.08)}
.sex-age-toggle{cursor:pointer;transition:all .18s ease}
.sex-age-toggle:not(.chart-chip-active){background:rgba(255,255,255,.025)}
@media (max-width:1399px){.metrics-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:991px){.dashboard-page{gap:1.2rem}.analytics-banner{flex-direction:column;align-items:flex-start}.metrics-grid{grid-template-columns:1fr}.chart-container-lg,.chart-container-sm{height:210px}.registry-toolbar{width:100%}.registry-toolbar .form-control,.registry-toolbar .form-select,#registryRsbsaSearch,#registryNameSearch{width:100%}}
@media (max-width:767px){.metric-card{min-height:176px;padding:1.45rem;border-radius:24px}.dashboard-filter-panel{padding:1.1rem}.chart-chip{padding:.52rem .8rem;font-size:.86rem}.chart-container-lg,.chart-container-sm{height:195px}.registry-table thead tr:last-child th{top:45px}}
</style>
@endsection

@section('scripts')
<script>
const endpoints={analytics:@json(route('rsbsa.analytics')),records:@json(route('rsbsa.records')),locations:@json(route('rsbsa.locations')),exportCsv:@json(route('rsbsa.export.csv')),exportExcel:@json(route('rsbsa.export.excel'))};
const state={page:1,province:@json($initialFilters['province']),municipality:@json($initialFilters['municipality']),barangay:@json($initialFilters['barangay']),livelihood:@json($initialFilters['livelihood']),gender:@json($initialFilters['gender']),category:@json($initialFilters['category']),search:@json($initialFilters['search']),sort:@json($initialFilters['sort']),direction:@json($initialFilters['direction']),per_page:@json($initialFilters['per_page'])};
const draftState={...state};
const elements={province:document.getElementById('province'),municipality:document.getElementById('municipality'),barangay:document.getElementById('barangay'),livelihood:document.getElementById('livelihood'),gender:document.getElementById('gender'),category:document.getElementById('category'),search:document.getElementById('search'),sortBy:document.getElementById('sortBy'),sortDirection:document.getElementById('sortDirection'),perPage:document.getElementById('perPage'),registryRsbsaSearch:document.getElementById('registryRsbsaSearch'),recordsTableBody:document.getElementById('recordsTableBody'),recordsSummary:document.getElementById('recordsSummary'),paginationControls:document.getElementById('paginationControls'),exportCsvBtn:document.getElementById('exportCsvBtn'),exportExcelBtn:document.getElementById('exportExcelBtn'),applyFiltersBtn:document.getElementById('applyFiltersBtn'),resetFiltersBtn:document.getElementById('resetFiltersBtn'),selectedFiltersPanel:document.getElementById('selectedFiltersPanel'),selectedFiltersList:document.getElementById('selectedFiltersList'),barangayChartCard:document.getElementById('barangayChartCard'),barangayChartContext:document.getElementById('barangayChartContext'),sexAgeToggles:document.querySelectorAll('.sex-age-toggle'),loadingPanels:{province:document.querySelector('[data-loading-panel="province"]'),municipality:document.querySelector('[data-loading-panel="municipality"]'),barangay:document.querySelector('[data-loading-panel="barangay"]'),sexAge:document.querySelector('[data-loading-panel="sexAge"]'),livelihood:document.querySelector('[data-loading-panel="livelihood"]'),gender:document.querySelector('[data-loading-panel="gender"]'),category:document.querySelector('[data-loading-panel="category"]'),records:document.querySelector('[data-loading-panel="records"]')},totalRegistered:document.getElementById('totalRegistered'),totalFarmers:document.getElementById('totalFarmers'),totalFisherfolk:document.getElementById('totalFisherfolk'),total4Ps:document.getElementById('total4Ps')};
const numberFormat=new Intl.NumberFormat();
const barPalettes={province:[['rgba(130,224,193,.96)','rgba(65,178,142,.42)'],['rgba(235,205,138,.96)','rgba(188,149,85,.38)'],['rgba(123,220,221,.96)','rgba(83,173,174,.4)'],['rgba(232,163,145,.96)','rgba(176,108,99,.38)'],['rgba(94,214,164,.96)','rgba(58,154,119,.38)']],municipality:[['rgba(120,219,221,.96)','rgba(76,165,179,.38)'],['rgba(234,195,119,.96)','rgba(193,141,73,.36)'],['rgba(123,223,189,.96)','rgba(74,169,136,.36)'],['rgba(230,152,131,.96)','rgba(184,105,90,.34)']],barangay:[['rgba(235,198,120,.96)','rgba(192,139,72,.36)'],['rgba(122,223,189,.96)','rgba(75,170,135,.38)'],['rgba(238,163,138,.96)','rgba(187,111,93,.34)'],['rgba(119,218,218,.96)','rgba(73,169,170,.36)']]};
let provinceChart,municipalityChart,barangayChart,sexByAgeChart,livelihoodChart,genderChart,categoryChart,registrySearchTimer;
let sexByAgeMode='stacked';

function chartTheme(){const styles=getComputedStyle(document.documentElement);return{muted:styles.getPropertyValue('--muted').trim()||'#8ca29a',grid:'rgba(233,246,241,.11)',gridStrong:'rgba(233,246,241,.18)',text:styles.getPropertyValue('--ink').trim()||'#eef7f2',tooltipBg:'rgba(7,14,12,.94)',tooltipBorder:'rgba(124,224,191,.18)'}}
function gridLineColor(theme,context){return context?.tick?.value===0?theme.gridStrong:theme.grid}
function params(src=state){const p=new URLSearchParams();Object.entries(src).forEach(([k,v])=>{if(v!==''&&v!==null&&v!==undefined)p.set(k,v)});return p}
function recordsParams(){const p=params();const rsbsa=elements.registryRsbsaSearch.value.trim();if(rsbsa)p.set('registry_rsbsa_no',rsbsa);const name=elements.registryNameSearch?.value.trim();if(name)p.set('search',name);return p}
async function fetchJson(url,p=new URLSearchParams()){const r=await fetch(`${url}?${p.toString()}`,{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});if(!r.ok)throw new Error('Request failed');return r.json()}
function setLoading(keys,on){keys.forEach((key)=>elements.loadingPanels[key]?.classList.toggle('is-loading',on))}
function populateSelect(select,options,placeholder,selected=''){select.innerHTML=`<option value="">${placeholder}</option>`;options.forEach((option)=>{select.insertAdjacentHTML('beforeend',`<option value="${option.name}" ${option.name===selected?'selected':''}>${option.name}</option>`)});select.disabled=options.length===0}
async function loadMunicipalities(reset=true){const selected=reset?'':draftState.municipality;draftState.municipality=selected;draftState.barangay='';populateSelect(elements.barangay,[],'All Barangays');if(!draftState.province){populateSelect(elements.municipality,[],'All Municipalities');return}const response=await fetchJson(endpoints.locations,new URLSearchParams({type:'municipalities',province:draftState.province}));populateSelect(elements.municipality,response.data,'All Municipalities',selected)}
async function loadBarangays(reset=true){const selected=reset?'':draftState.barangay;draftState.barangay=selected;if(!draftState.municipality){populateSelect(elements.barangay,[],'All Barangays');return}const response=await fetchJson(endpoints.locations,new URLSearchParams({type:'barangays',province:draftState.province,municipality:draftState.municipality}));populateSelect(elements.barangay,response.data,'All Barangays',selected)}
function formatCompactNumber(value){return numberFormat.format(value??0)}
function gradientForBar(context,palette){const chart=context.chart;const dataIndex=context.dataIndex;if(dataIndex==null||!palette||!palette.length)return 'rgba(125,232,199,.8)';const area=chart.chartArea;if(!area)return palette[0][0];const entry=palette[dataIndex%palette.length];if(!entry||!entry.length)return palette[0][0];const [topColor,bottomColor]=entry;const gradient=chart.ctx.createLinearGradient(0,area.top,0,area.bottom);gradient.addColorStop(0,topColor);gradient.addColorStop(.55,topColor.replace('.96','.78').replace('.95','.78'));gradient.addColorStop(1,bottomColor);return gradient}
function makeBarChart(id,palette,config={}){const theme=chartTheme();return new Chart(document.getElementById(id),{type:'bar',data:{labels:[],datasets:[{data:[],backgroundColor:(context)=>gradientForBar(context,palette),borderColor:'rgba(255,255,255,.08)',borderWidth:1,borderRadius:12,borderSkipped:false,categoryPercentage:config.categoryPercentage??.72,barPercentage:config.barPercentage??.82,maxBarThickness:config.maxBarThickness??44}]},options:{animation:{duration:680,easing:'easeOutQuart'},responsive:true,maintainAspectRatio:false,layout:{padding:{top:18,right:8,left:8,bottom:2}},plugins:{legend:{display:false},tooltip:{displayColors:false,backgroundColor:theme.tooltipBg,borderColor:theme.tooltipBorder,borderWidth:1,titleColor:'#f9fdfb',bodyColor:'#d9eee5',padding:12,callbacks:{label:(ctx)=>` ${formatCompactNumber(ctx.parsed.y)} records`}}},scales:{y:{beginAtZero:true,ticks:{precision:0,color:theme.muted,padding:8,callback:(value)=>formatCompactNumber(value)},grid:{color:(context)=>gridLineColor(theme,context),drawBorder:false},border:{display:false}},x:{ticks:{autoSkip:false,maxRotation:config.maxRotation??0,minRotation:0,color:theme.muted,padding:8,font:{size:11,weight:'600'}},grid:{display:true,color:theme.grid,drawBorder:false},border:{display:false}}}}})}
function makeCircularChart(id,type,colors){
    const theme=chartTheme();
    return new Chart(document.getElementById(id),{
        type:type,
        data:{
            labels:[],
            datasets:[{
                data:[],
                backgroundColor:colors,
                borderWidth:0,
                hoverOffset:8,
                spacing:2
            }]
        },
        options:{
            animation:{duration:600,easing:'easeOutQuart'},
            responsive:true,
            maintainAspectRatio:false,
            layout:{padding:{top:8,bottom:8}},
            plugins:{
                legend:{
                    position:'bottom',
                    labels:{
                        color:theme.muted,
                        usePointStyle:true,
                        pointStyle:'circle',
                        padding:16,
                        font:{size:11,weight:'600'}
                    }
                },
                tooltip:{
                    backgroundColor:theme.tooltipBg,
                    borderColor:theme.tooltipBorder,
                    borderWidth:1,
                    titleColor:'#f9fdfb',
                    bodyColor:'#d9eee5',
                    padding:12,
                    callbacks:{label:(ctx)=>`${ctx.label}: ${formatCompactNumber(ctx.parsed)}`}
                }
            },
            cutout:type==='doughnut'?'67%':0
        }
    });
}
function makeSexByAgeChart(){
    const theme=chartTheme();
    return new Chart(document.getElementById('sexByAgeChart'),{
        type:'bar',
        data:{
            labels:[],
            datasets:[
                {
                    label:'Male',
                    data:[],
                    backgroundColor:'rgba(115,215,223,.9)',
                    borderRadius:10,
                    borderSkipped:false,
                    maxBarThickness:28
                },
                {
                    label:'Female',
                    data:[],
                    backgroundColor:'rgba(240,149,194,.88)',
                    borderRadius:10,
                    borderSkipped:false,
                    maxBarThickness:28
                }
            ]
        },
        options:{
            animation:{duration:640,easing:'easeOutQuart'},
            responsive:true,
            maintainAspectRatio:false,
            interaction:{mode:'index',intersect:false},
            plugins:{
                legend:{
                    position:'top',
                    align:'end',
                    labels:{
                        color:theme.text,
                        usePointStyle:true,
                        pointStyle:'circle',
                        padding:18,
                        font:{size:12,weight:'700'}
                    }
                },
                tooltip:{
                    backgroundColor:theme.tooltipBg,
                    borderColor:theme.tooltipBorder,
                    borderWidth:1,
                    titleColor:'#f9fdfb',
                    bodyColor:'#d9eee5',
                    padding:12,
                    callbacks:{label:(ctx)=>`${ctx.dataset.label}: ${formatCompactNumber(ctx.parsed.y)}`}
                }
            },
            scales:{
                y:{
                    stacked:sexByAgeMode==='stacked',
                    beginAtZero:true,
                    ticks:{
                        precision:0,
                        color:theme.muted,
                        padding:8,
                        callback:(value)=>formatCompactNumber(value)
                    },
                    grid:{
                        color:(context)=>gridLineColor(theme,context),
                        drawBorder:false
                    },
                    border:{display:false}
                },
                x:{
                    stacked:sexByAgeMode==='stacked',
                    ticks:{
                        color:theme.muted,
                        padding:8,
                        font:{size:11,weight:'600'}
                    },
                    grid:{
                        display:true,
                        color:theme.grid,
                        drawBorder:false
                    },
                    border:{display:false}
                }
            }
        }
    });
}
function destroyCharts(){[provinceChart,municipalityChart,barangayChart,sexByAgeChart,livelihoodChart,genderChart,categoryChart].forEach((chart)=>chart?.destroy())}
function initCharts(){provinceChart=makeBarChart('provinceChart',barPalettes.province,{categoryPercentage:.76,barPercentage:.78,maxBarThickness:32,maxRotation:0});municipalityChart=makeBarChart('municipalityChart',barPalettes.municipality,{categoryPercentage:.7,barPercentage:.82,maxBarThickness:24,maxRotation:34});barangayChart=makeBarChart('barangayChart',barPalettes.barangay,{categoryPercentage:.7,barPercentage:.82,maxBarThickness:24,maxRotation:34});sexByAgeChart=makeSexByAgeChart();livelihoodChart=makeCircularChart('livelihoodChart','doughnut',['#5de1b0','#7acde0','#e6c676','#ef9c7f']);genderChart=makeCircularChart('genderChart','pie',['#73d7df','#f095c2']);categoryChart=makeCircularChart('categoryChart','doughnut',['#53d39d','#e0c372','#86a898','#e9957a'])}
function updateChart(chart,payload){chart.data.labels=payload.labels;chart.data.datasets[0].data=payload.data;chart.update()}
function updateSexByAgeChart(payload){sexByAgeChart.data.labels=payload.labels;sexByAgeChart.data.datasets=payload.datasets.map((dataset,index)=>({label:dataset.label,data:dataset.data,backgroundColor:index===0?'rgba(115,215,223,.9)':'rgba(240,149,194,.88)',borderRadius:10,borderSkipped:false,maxBarThickness:28}));sexByAgeChart.options.scales.x.stacked=sexByAgeMode==='stacked';sexByAgeChart.options.scales.y.stacked=sexByAgeMode==='stacked';sexByAgeChart.update()}
function syncSexAgeToggleState(){elements.sexAgeToggles.forEach((button)=>button.classList.toggle('chart-chip-active',button.dataset.mode===sexByAgeMode))}
function flagBadge(active,mirror=false){const cls=active?(mirror?'is-mirror-on':'is-on'):(mirror?'is-mirror-off':'is-off');return `<span class="registry-badge ${cls}">${active?'YES':'NO'}</span>`}
function escapeHtml(value){return String(value).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;')}
function displayValue(value){return value?escapeHtml(value):'<span class="registry-cell-muted">-</span>'}
function renderRecordsTable(records){if(!records.length){elements.recordsTableBody.innerHTML='<tr><td colspan="19" class="text-center text-muted py-4">No records matched the current filters.</td></tr>';return}elements.recordsTableBody.innerHTML=records.map((record)=>`<tr><td>${displayValue(record.rsbsa_no)}</td><td>${displayValue(record.first_name)}</td><td>${displayValue(record.last_name)}</td><td>${displayValue(record.ext_name)}</td><td>${displayValue(record.farmer_address?.barangay||record.barangay)}</td><td>${displayValue(record.farmer_address?.municipality||record.municipality)}</td><td>${displayValue(record.farmer_address?.province||record.province)}</td><td>${displayValue(record.birthday)}</td><td>${displayValue(record.gender)}</td><td>${flagBadge(record.farmer)}</td><td>${flagBadge(record.farmworker)}</td><td>${flagBadge(record.fisherfolk)}</td><td>${flagBadge(record.ip)}</td><td>${flagBadge(record.pwd)}</td><td>${flagBadge(record.four_ps)}</td><td>${flagBadge(record.agriyouth)}</td><td>${flagBadge(record.farmer,true)}</td><td>${flagBadge(record.farmworker,true)}</td><td>${flagBadge(record.fisherfolk,true)}</td></tr>`).join('')}
function renderPagination(p){elements.recordsSummary.textContent=p.total?`Showing ${p.from} to ${p.to} of ${formatCompactNumber(p.total)} records`:'No records found';let html=`<button type="button" class="btn btn-sm btn-outline-light" ${p.current_page===1?'disabled':''} data-page="${p.current_page-1}">Prev</button>`;for(let page=1;page<=p.last_page;page++){if(page===1||page===p.last_page||Math.abs(page-p.current_page)<=1){html+=`<button type="button" class="btn btn-sm ${page===p.current_page?'btn-success':'btn-outline-light'}" data-page="${page}">${page}</button>`}}html+=`<button type="button" class="btn btn-sm btn-outline-light" ${p.current_page===p.last_page?'disabled':''} data-page="${p.current_page+1}">Next</button>`;elements.paginationControls.innerHTML=html}
function updateStats(stats){elements.totalRegistered.textContent=formatCompactNumber(stats.total);elements.totalFarmers.textContent=formatCompactNumber(stats.farmers);elements.totalFisherfolk.textContent=formatCompactNumber(stats.fisherfolk);elements.total4Ps.textContent=formatCompactNumber(stats.four_ps)}
function syncExportLinks(){const p=params();elements.exportCsvBtn.href=`${endpoints.exportCsv}?${p.toString()}`;elements.exportExcelBtn.href=`${endpoints.exportExcel}?${p.toString()}`}
function renderSelectedFilters(){const entries=[['Province',state.province],['Municipality',state.municipality],['Barangay',state.barangay],['Livelihood',state.livelihood],['Gender',state.gender],['Category',state.category],['Search',state.search]].filter(([,v])=>v);elements.selectedFiltersList.innerHTML='';if(!entries.length){elements.selectedFiltersPanel.classList.add('d-none');return}entries.forEach(([label,value])=>{const chip=document.createElement('span');chip.className='selected-filter-chip';chip.textContent=`${label}: ${value}`;elements.selectedFiltersList.appendChild(chip)});elements.selectedFiltersPanel.classList.remove('d-none')}
async function refreshAnalytics(){setLoading(['province','municipality','barangay','sexAge','livelihood','gender','category'],true);try{console.log('Fetching analytics from:', endpoints.analytics);const payload=await fetchJson(endpoints.analytics,params());console.log('Analytics data received:', payload);updateStats(payload.stats);updateChart(provinceChart,payload.charts.province);updateChart(municipalityChart,payload.charts.municipality);updateChart(barangayChart,payload.charts.barangay);updateSexByAgeChart(payload.charts.sex_by_age);elements.barangayChartCard.classList.toggle('d-none',!state.municipality);elements.barangayChartContext.textContent=state.municipality?`Top barangays inside ${state.municipality}.`:'Select and save a municipality filter to view barangay results.';updateChart(livelihoodChart,payload.charts.livelihood);updateChart(genderChart,payload.charts.gender);updateChart(categoryChart,payload.charts.category)}catch(err){console.error('Analytics fetch failed:', err);}finally{setLoading(['province','municipality','barangay','sexAge','livelihood','gender','category'],false)}}
async function refreshRecords(){setLoading(['records'],true);elements.recordsTableBody.innerHTML='<tr><td colspan="19" class="text-center text-muted py-4">Loading records...</td></tr>';try{console.log('Fetching records from:', endpoints.records);const payload=await fetchJson(endpoints.records,recordsParams());console.log('Records data received:', payload);renderRecordsTable(payload.data);renderPagination(payload.pagination)}catch(err){console.error('Records fetch failed:', err);}finally{setLoading(['records'],false)}}
async function refreshDashboard(){syncExportLinks();await Promise.all([refreshAnalytics(),refreshRecords()])}
async function rebuildChartsAndRefresh(){destroyCharts();initCharts();await refreshAnalytics()}
function bindFilters(){elements.province.addEventListener('change',async(e)=>{draftState.province=e.target.value;await loadMunicipalities()});elements.municipality.addEventListener('change',async(e)=>{draftState.municipality=e.target.value;await loadBarangays()});elements.barangay.addEventListener('change',(e)=>{draftState.barangay=e.target.value});['livelihood','gender','category','search'].forEach((key)=>elements[key].addEventListener(key==='search'?'input':'change',(e)=>{draftState[key]=e.target.value.trim?e.target.value.trim():e.target.value}));elements.sexAgeToggles.forEach((button)=>button.addEventListener('click',()=>{sexByAgeMode=button.dataset.mode;syncSexAgeToggleState();if(sexByAgeChart){sexByAgeChart.options.scales.x.stacked=sexByAgeMode==='stacked';sexByAgeChart.options.scales.y.stacked=sexByAgeMode==='stacked';sexByAgeChart.update()}}));elements.applyFiltersBtn.addEventListener('click',async()=>{Object.assign(state,draftState,{page:1});renderSelectedFilters();await refreshDashboard()});elements.registryRsbsaSearch.addEventListener('input',(e)=>{clearTimeout(registrySearchTimer);state.page=1;registrySearchTimer=setTimeout(async()=>{e.target.value=e.target.value.trimStart();await refreshRecords()},250)});elements.searchNameBtn?.addEventListener('click',async()=>{state.page=1;await refreshRecords()});elements.clearSearchBtn?.addEventListener('click',async()=>{if(elements.registryNameSearch)elements.registryNameSearch.value='';if(elements.registryRsbsaSearch)elements.registryRsbsaSearch.value='';state.page=1;await refreshRecords()});elements.sortBy.addEventListener('change',async(e)=>{state.sort=e.target.value;await refreshRecords();syncExportLinks()});elements.sortDirection.addEventListener('change',async(e)=>{state.direction=e.target.value;await refreshRecords();syncExportLinks()});elements.perPage.addEventListener('change',async(e)=>{state.per_page=e.target.value;state.page=1;await refreshRecords();syncExportLinks()});elements.paginationControls.addEventListener('click',async(e)=>{const button=e.target.closest('[data-page]');if(!button)return;state.page=button.dataset.page;await refreshRecords();syncExportLinks()});elements.resetFiltersBtn.addEventListener('click',async()=>{Object.assign(state,{page:1,province:'',municipality:'',barangay:'',livelihood:'',gender:'',category:'',search:'',sort:'name',direction:'asc',per_page:10});Object.assign(draftState,state);elements.province.value='';elements.municipality.value='';elements.barangay.value='';elements.livelihood.value='';elements.gender.value='';elements.category.value='';elements.search.value='';elements.registryRsbsaSearch.value='';elements.sortBy.value='name';elements.sortDirection.value='asc';elements.perPage.value='10';populateSelect(elements.municipality,[],'All Municipalities');populateSelect(elements.barangay,[],'All Barangays');renderSelectedFilters();await refreshDashboard()})}
window.addEventListener('rsbsa:theme-change',()=>{rebuildChartsAndRefresh().catch((error)=>{console.error('Theme chart rebuild failed.',error)})})
document.addEventListener('DOMContentLoaded',async()=>{
    console.log('Dashboard DOM loaded, starting initialization...');
    setLoading(['province','municipality','barangay','sexAge','livelihood','gender','category','records'],true);
    try{
        console.log('Syncing sex age toggle state...');
        syncSexAgeToggleState();
        console.log('Initializing charts...');
        initCharts();
        console.log('Binding filters...');
        bindFilters();
        console.log('Rendering selected filters...');
        renderSelectedFilters();
        console.log('Refreshing dashboard...');
        await refreshDashboard();
        console.log('Dashboard refresh complete!');
    }catch(error){
        console.error('Dashboard bootstrap failed.',error);
        setLoading(['province','municipality','barangay','sexAge','livelihood','gender','category','records'],false);
    }
});
</script>
@endsection
