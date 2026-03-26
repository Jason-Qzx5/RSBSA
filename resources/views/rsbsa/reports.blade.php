@extends('layouts.app')

@section('title', 'Reports - RSBSA Statistical Monitoring System')

@section('content')
<div class="page-header">
    <div>
        <h1 class="h3"><i class="fas fa-file-alt me-2"></i>Statistical Reports</h1>
        <p>Generate exports, scan headline metrics, and start custom reporting from a wider control panel.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-users fa-3x text-primary"></i>
                </div>
                <h5>Registered Beneficiaries</h5>
                <p class="text-muted small">Complete list of all registered farmers, fisherfolk, farm workers, and agripreneurs.</p>
                <button class="btn btn-outline-primary btn-sm" onclick="generateReport('beneficiaries')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-map-marker-alt fa-3x text-success"></i>
                </div>
                <h5>Province Summary</h5>
                <p class="text-muted small">Statistical breakdown of registered individuals per province.</p>
                <button class="btn btn-outline-success btn-sm" onclick="generateReport('province')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-chart-pie fa-3x text-info"></i>
                </div>
                <h5>Livelihood Distribution</h5>
                <p class="text-muted small">Report showing distribution across different livelihood categories.</p>
                <button class="btn btn-outline-info btn-sm" onclick="generateReport('livelihood')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-venus-mars fa-3x text-warning"></i>
                </div>
                <h5>Gender Analysis</h5>
                <p class="text-muted small">Gender distribution analysis across all regions.</p>
                <button class="btn btn-outline-warning btn-sm" onclick="generateReport('gender')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-users-slash fa-3x text-secondary"></i>
                </div>
                <h5>Age Group Analysis</h5>
                <p class="text-muted small">Distribution of beneficiaries by age brackets.</p>
                <button class="btn btn-outline-secondary btn-sm" onclick="generateReport('age')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-hands-helping fa-3x text-primary"></i>
                </div>
                <h5>4Ps Beneficiaries</h5>
                <p class="text-muted small">Report on Pantawid Pamilyang Pilipino Program beneficiaries.</p>
                <button class="btn btn-outline-primary btn-sm" onclick="generateReport('4ps')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-globe-asia fa-3x text-success"></i>
                </div>
                <h5>Indigenous Peoples (IP)</h5>
                <p class="text-muted small">Report on registered Indigenous Peoples beneficiaries.</p>
                <button class="btn btn-outline-success btn-sm" onclick="generateReport('ip')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-universal-access fa-3x text-info"></i>
                </div>
                <h5>PWD Beneficiaries</h5>
                <p class="text-muted small">Report on Persons with Disabilities beneficiaries.</p>
                <button class="btn btn-outline-info btn-sm" onclick="generateReport('pwd')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-city fa-3x text-warning"></i>
                </div>
                <h5>Municipality Summary</h5>
                <p class="text-muted small">Breakdown by municipality within each province.</p>
                <button class="btn btn-outline-warning btn-sm" onclick="generateReport('municipality')">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="report-icon mb-3">
                    <i class="fas fa-file-excel fa-3x text-success"></i>
                </div>
                <h5>Full Data Export</h5>
                <p class="text-muted small">Export complete database in Excel/CSV format.</p>
                <button class="btn btn-success btn-sm" onclick="generateReport('full')">
                    <i class="fas fa-download me-1"></i> Export Excel
                </button>
            </div>
        </div>
    </div>
    
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-calendar-alt me-2"></i> Generate Custom Report
            </div>
            <div class="card-body">
                <form class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Report Type</label>
                        <select class="form-select" id="reportType">
                            <option value="">Select Type</option>
                            <option value="summary">Summary Report</option>
                            <option value="detailed">Detailed Report</option>
                            <option value="comparative">Comparative Analysis</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Province</label>
                        <select class="form-select" id="reportProvince">
                            <option value="">All Provinces</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Format</label>
                        <select class="form-select" id="reportFormat">
                            <option value="csv">CSV</option>
                            <option value="excel">Excel</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-primary w-100" onclick="generateCustomReport()">
                            <i class="fas fa-cog me-1"></i> Generate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-line me-2"></i> Quick Statistics Summary
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody id="statsTableBody">
                            <tr><td colspan="3" class="text-center">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const endpoints = {
        analytics: @json(route('rsbsa.analytics')),
        locations: @json(route('rsbsa.locations')),
        exportCsv: @json(route('rsbsa.export.csv')),
    };

    async function fetchJson(url, params = {}) {
        const r = await fetch(`${url}?${new URLSearchParams(params)}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!r.ok) throw new Error('Request failed');
        return r.json();
    }

    async function loadQuickStats() {
        try {
            const data = await fetchJson(endpoints.analytics);
            const stats = data.stats;
            const total = stats.total || 1;
            
            const rows = [
                { icon: 'tractor', label: 'Farmers', count: stats.farmers, color: 'text-success' },
                { icon: 'fish', label: 'Fisherfolk', count: stats.fisherfolk, color: 'text-info' },
                { icon: 'hands', label: 'Farm Workers', count: stats.farmworkers, color: 'text-warning' },
                { icon: 'store', label: 'AGRIYOUTH', count: stats.agriyouth || 0, color: 'text-primary' },
            ];
            
            let html = '';
            rows.forEach(row => {
                const pct = ((row.count / total) * 100).toFixed(1);
                html += `<tr>
                    <td><i class="fas fa-${row.icon} me-2 ${row.color}"></i>${row.label}</td>
                    <td>${row.count.toLocaleString()}</td>
                    <td>${pct}%</td>
                </tr>`;
            });
            html += `<tr class="table-primary">
                <td><strong>Total Registered</strong></td>
                <td><strong>${total.toLocaleString()}</strong></td>
                <td><strong>100%</strong></td>
            </tr>`;
            document.getElementById('statsTableBody').innerHTML = html;
        } catch (e) {
            document.getElementById('statsTableBody').innerHTML = '<tr><td colspan="3" class="text-center text-danger">Failed to load stats</td></tr>';
        }
    }

    async function loadProvinces() {
        try {
            const data = await fetchJson(endpoints.locations, { type: 'provinces' });
            const select = document.getElementById('reportProvince');
            data.data.forEach(p => {
                select.insertAdjacentHTML('beforeend', `<option value="${p.name}">${p.name}</option>`);
            });
        } catch (e) {
            console.error('Failed to load provinces', e);
        }
    }

    function generateReport(type) {
        const params = new URLSearchParams();
        
        switch(type) {
            case 'beneficiaries':
                window.location.href = `${endpoints.exportCsv}`;
                break;
            case 'province':
                window.location.href = `${endpoints.exportCsv}&group=province`;
                break;
            case 'livelihood':
                window.location.href = `${endpoints.exportCsv}&group=livelihood`;
                break;
            case 'gender':
                window.location.href = `${endpoints.exportCsv}&group=gender`;
                break;
            case 'age':
                window.location.href = `${endpoints.exportCsv}&group=age`;
                break;
            case '4ps':
                window.location.href = `${endpoints.exportCsv}&filter=4ps`;
                break;
            case 'ip':
                window.location.href = `${endpoints.exportCsv}&filter=ip`;
                break;
            case 'pwd':
                window.location.href = `${endpoints.exportCsv}&filter=pwd`;
                break;
            case 'municipality':
                window.location.href = `${endpoints.exportCsv}&group=municipality`;
                break;
            case 'full':
                window.location.href = `${endpoints.exportCsv}`;
                break;
        }
        
        setTimeout(() => {
            alert('Your download should start automatically. If not, please check your downloads folder.');
        }, 500);
    }

    function generateCustomReport() {
        const type = document.getElementById('reportType').value;
        const province = document.getElementById('reportProvince').value;
        
        if (!type) {
            alert('Please select a report type.');
            return;
        }
        
        const params = new URLSearchParams();
        if (province) params.set('province', province);
        
        window.location.href = `${endpoints.exportCsv}&${params.toString()}`;
        
        setTimeout(() => {
            alert('Your download should start automatically.');
        }, 500);
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadQuickStats();
        loadProvinces();
    });
</script>
@endsection
