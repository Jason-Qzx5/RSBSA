<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RSBSA Monitoring System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-green: #2E7D32;
            --secondary-green: #4CAF50;
            --accent-teal: #00897B;
            --light-green: #E8F5E9;
            --soft-blue: #E3F2FD;
            --background: #F5F7FA;
            --card-bg: #FFFFFF;
            --text-primary: #1A1A2E;
            --text-secondary: #64748B;
            --border: #E2E8F0;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'IBM Plex Sans', sans-serif;
            background: var(--background);
            color: var(--text-primary);
            min-height: 100vh;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'DM Sans', sans-serif;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1B5E20 0%, #2E7D32 50%, #1B5E20 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            padding: 24px 0;
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 0 24px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 24px;
        }

        .sidebar-brand .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-brand .logo-icon {
            width: 42px;
            height: 42px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #fff;
        }

        .sidebar-brand .logo-text {
            color: #fff;
            font-weight: 700;
            font-size: 18px;
            font-family: 'DM Sans', sans-serif;
        }

        .sidebar-brand .logo-subtitle {
            color: rgba(255,255,255,0.6);
            font-size: 11px;
            margin-top: 2px;
        }

        .sidebar-nav {
            padding: 0 12px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 4px;
            transition: all 0.2s ease;
            font-weight: 500;
            cursor: pointer;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }

        .nav-item.active {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }

        .nav-item i {
            font-size: 18px;
        }

        /* Main Content */
        .main-wrapper {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .header {
            height: 70px;
            background: linear-gradient(135deg, #2E7D32 0%, #00897B 100%);
            padding: 0 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-title {
            color: #fff;
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-title i {
            font-size: 24px;
        }

        .header-user {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #fff;
            cursor: pointer;
            padding: 8px 16px;
            border-radius: 50px;
            background: rgba(255,255,255,0.1);
            transition: background 0.2s ease;
        }

        .header-user:hover {
            background: rgba(255,255,255,0.2);
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #66BB6A 0%, #00897B 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
        }

        .user-role {
            font-size: 11px;
            opacity: 0.8;
        }

        /* Content Area */
        .content {
            padding: 28px 32px;
            flex: 1;
        }

        /* Filter Section */
        .filter-section {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: var(--shadow);
        }

        .filter-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .filter-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-title i {
            color: var(--primary-green);
        }

        .reset-btn {
            padding: 8px 16px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .reset-btn:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }

        .filter-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }

        .filter-group {
            flex: 1;
            min-width: 180px;
        }

        .filter-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            color: var(--text-primary);
            background: var(--card-bg);
            cursor: pointer;
            transition: all 0.2s ease;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748B' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        .filter-toggles {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .toggle-btn {
            padding: 10px 18px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            border-radius: 25px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .toggle-btn:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
        }

        .toggle-btn.active {
            background: linear-gradient(135deg, #2E7D32 0%, #00897B 100%);
            border-color: transparent;
            color: #fff;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-green), var(--accent-teal));
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 16px;
        }

        .stat-icon.green {
            background: var(--light-green);
            color: var(--primary-green);
        }

        .stat-icon.teal {
            background: #E0F2F1;
            color: var(--accent-teal);
        }

        .stat-icon.blue {
            background: var(--soft-blue);
            color: #1976D2;
        }

        .stat-icon.orange {
            background: #FFF3E0;
            color: #F57C00;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            line-height: 1;
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-secondary);
            margin-top: 8px;
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            margin-top: 12px;
        }

        .stat-trend.up {
            color: var(--primary-green);
        }

        .stat-trend.down {
            color: #E53935;
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .chart-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .chart-card:hover {
            box-shadow: var(--shadow-hover);
        }

        .chart-card.full-width {
            grid-column: span 2;
        }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-title i {
            color: var(--primary-green);
        }

        .chart-container {
            position: relative;
            height: 280px;
        }

        .chart-container.small {
            height: 240px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-wrapper {
                margin-left: 0;
            }
            .charts-grid {
                grid-template-columns: 1fr;
            }
            .chart-card.full-width {
                grid-column: span 1;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .filter-controls {
                flex-direction: column;
            }
            .filter-group {
                min-width: 100%;
            }
            .content {
                padding: 20px;
            }
            .header {
                padding: 0 20px;
            }
            .mobile-toggle {
                display: block;
            }
        }

        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            color: #fff;
            font-size: 24px;
            cursor: pointer;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--background);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--text-secondary);
        }

        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }

        @media (max-width: 992px) {
            .sidebar-overlay.show {
                display: block;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Overlay -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="bi bi-tree"></i>
                    </div>
                    <div>
                        <div class="logo-text">RSBSA</div>
                        <div class="logo-subtitle">Registry System</div>
                    </div>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a class="nav-item active">
                    <i class="bi bi-grid-1x2"></i>
                    <span>Dashboard</span>
                </a>
                <a class="nav-item">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>Reports</span>
                </a>
                <a class="nav-item">
                    <i class="bi bi-graph-up"></i>
                    <span>Analytics</span>
                </a>
                <a class="nav-item">
                    <i class="bi bi-people"></i>
                    <span>Beneficiaries</span>
                </a>
                <a class="nav-item">
                    <i class="bi bi-gear"></i>
                    <span>Settings</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="main-wrapper">
            <!-- Header -->
            <header class="header">
                <div class="header-title">
                    <button class="mobile-toggle" id="mobileToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <i class="bi bi-bar-chart-fill"></i>
                    RSBSA Monitoring System
                </div>
                <div class="header-user">
                    <div class="user-avatar">JD</div>
                    <div class="user-info">
                        <span class="user-name">John Doe</span>
                        <span class="user-role">Administrator</span>
                    </div>
                    <i class="bi bi-chevron-down"></i>
                </div>
            </header>

            <!-- Content -->
            <main class="content">
                <!-- Filters -->
                <section class="filter-section">
                    <div class="filter-header">
                        <div class="filter-title">
                            <i class="bi bi-funnel"></i>
                            Filter Data
                        </div>
                        <button class="reset-btn" onclick="resetFilters()">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Reset Filters
                        </button>
                    </div>
                    <div class="filter-controls">
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="bi bi-person-badge"></i> Livelihood
                            </label>
                            <select class="filter-select" id="livelihoodFilter">
                                <option value="">All Livelihoods</option>
                                <option value="farmer">FARMER</option>
                                <option value="fisherfolk">FISHER FOLKS</option>
                                <option value="farm_worker">FARMWORKER</option>
                                <option value="agripreneur">AGRIYOUTH</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="bi bi-map"></i> Province
                            </label>
                            <select class="filter-select" id="provinceFilter" onchange="updateMunicipalities()">
                                <option value="">All Provinces</option>
                                <option value="bukidnon">Bukidnon</option>
                                <option value="camiguin">Camiguin</option>
                                <option value="lanao_del_norte">Lanao del Norte</option>
                                <option value="misamis_occidental">Misamis Occidental</option>
                                <option value="misamis_oriental">Misamis Oriental</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="bi bi-building"></i> Municipality
                            </label>
                            <select class="filter-select" id="municipalityFilter">
                                <option value="">All Municipalities</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="bi bi-gender-ambiguous"></i> Gender
                            </label>
                            <div class="filter-toggles" id="genderToggles">
                                <button class="toggle-btn" data-value="male" onclick="toggleFilter('gender', 'male', this)">Male</button>
                                <button class="toggle-btn" data-value="female" onclick="toggleFilter('gender', 'female', this)">Female</button>
                            </div>
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="bi bi-tags"></i> Category
                            </label>
                            <div class="filter-toggles" id="categoryToggles">
                                <button class="toggle-btn" data-value="4ps" onclick="toggleFilter('category', '4ps', this)">4Ps</button>
                                <button class="toggle-btn" data-value="ips" onclick="toggleFilter('category', 'ips', this)">IPs</button>
                                <button class="toggle-btn" data-value="pwd" onclick="toggleFilter('category', 'pwd', this)">PWD</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Stats Cards -->
                <section class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon green">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stat-value" id="totalRegistered">52,847</div>
                        <div class="stat-label">Total Registered</div>
                        <div class="stat-trend up">
                            <i class="bi bi-arrow-up"></i>
                            <span>12.5% from last month</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">
                            <i class="bi bi-tree-fill"></i>
                        </div>
                        <div class="stat-value" id="activeFarmers">28,432</div>
                        <div class="stat-label">Active Farmers</div>
                        <div class="stat-trend up">
                            <i class="bi bi-arrow-up"></i>
                            <span>8.3% from last month</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon teal">
                            <i class="bi bi-water"></i>
                        </div>
                        <div class="stat-value" id="fisherfolk">8,215</div>
                        <div class="stat-label">Fisherfolk</div>
                        <div class="stat-trend up">
                            <i class="bi bi-arrow-up"></i>
                            <span>5.7% from last month</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange">
                            <i class="bi bi-briefcase-fill"></i>
                        </div>
                        <div class="stat-value" id="farmWorkers">16,200</div>
                        <div class="stat-label">Farm Workers</div>
                        <div class="stat-trend up">
                            <i class="bi bi-arrow-up"></i>
                            <span>3.2% from last month</span>
                        </div>
                    </div>
                </section>

                <!-- Charts -->
                <section class="charts-grid">
                    <div class="chart-card full-width">
                        <div class="chart-header">
                            <div class="chart-title">
                                <i class="bi bi-bar-chart-fill"></i>
                                Registered Individuals per Province
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="provinceChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title">
                                <i class="bi bi-pie-chart-fill"></i>
                                Livelihood Distribution
                            </div>
                        </div>
                        <div class="chart-container small">
                            <canvas id="livelihoodChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title">
                                <i class="bi bi-gender-ambiguous"></i>
                                Gender Distribution
                            </div>
                        </div>
                        <div class="chart-container small">
                            <canvas id="genderChart"></canvas>
                        </div>
                    </div>
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title">
                                <i class="bi bi-tags-fill"></i>
                                Category Distribution
                            </div>
                        </div>
                        <div class="chart-container small">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        // Municipality data by province
        const municipalitiesByProvince = {
            bukidnon: ['Malaybalay City', 'Valencia City', 'Kidapawan City', 'Cagayan de Oro City', 'Maramag', 'Quezon', 'San Fernando', 'Libona', 'Baungon', 'Talakag', 'Dumingag', 'Wao', 'Kalilangan', 'Pangantucan', 'Lantapan', 'Campostela'],
            camiguin: ['Mambajao', 'Catarman', 'Guinsiliban', 'Mahinog', 'Sagay'],
            lanao_del_norte: ['Iligan City', 'Kapatagan', 'Tubod', 'Baroy', 'Lala', 'Kolonawa', 'Munai', 'Nunukan', 'Pantao Ragat', 'Baloi', 'Magsaysay', 'Sapad', 'Tagoloan', 'Tugaya', 'Tangcal'],
            misamis_occidental: ['Oroquieta City', 'Ozamis City', 'Tangub City', 'Clarin', 'Concepcion', 'Don Victoriano Chiong', 'Jimenez', ' Lopez Jaena', 'Panaon', 'Plaridel', 'Sapang Dalaga', 'Sinacaban', 'Tudela'],
            misamis_oriental: ['Cagayan de Oro City', 'Gingoog City', 'El Salvador City', 'Balingasag', 'Balingoan', 'Binuangan', 'Claveria', 'Gitagum', 'Initao', 'Jasaan', 'Kinoguitan', 'Lagonglong', 'Lugait', 'Magsaysay', 'Manticao', 'Medina', 'Naawan', 'Opol', 'Salay', 'Sugbongcogon', 'Tagoloan', 'Villanueva']
        };

        // Mock data
        const mockData = {
            total: 52847,
            byProvince: {
                bukidnon: 18420,
                camiguin: 4235,
                lanao_del_norte: 11280,
                misamis_occidental: 8975,
                misamis_oriental: 9937
            },
            byLivelihood: {
                farmer: 28432,
                fisherfolk: 8215,
                farm_worker: 16200
            },
            byGender: {
                male: 29847,
                female: 23000
            },
            byCategory: {
                '4ps': 18500,
                ips: 8432,
                pwd: 25915
            }
        };

        // Chart instances
        let provinceChart, livelihoodChart, genderChart, categoryChart;

        // Active filters
        let activeFilters = {
            gender: [],
            category: []
        };

        // Initialize charts
        function initCharts() {
            // Province Bar Chart
            const provinceCtx = document.getElementById('provinceChart').getContext('2d');
            provinceChart = new Chart(provinceCtx, {
                type: 'bar',
                data: {
                    labels: ['Bukidnon', 'Camiguin', 'Lanao del Norte', 'Misamis Occidental', 'Misamis Oriental'],
                    datasets: [{
                        label: 'Registered',
                        data: [18420, 4235, 11280, 8975, 9937],
                        backgroundColor: 'rgba(46, 125, 50, 0.85)',
                        borderColor: '#2E7D32',
                        borderWidth: 1,
                        borderRadius: 8,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#1A1A2E',
                            titleFont: { family: 'DM Sans', size: 13 },
                            bodyFont: { family: 'IBM Plex Sans', size: 12 },
                            padding: 12,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: 'IBM Plex Sans', size: 12 }, color: '#64748B' }
                        },
                        y: {
                            grid: { color: '#E2E8F0' },
                            ticks: { font: { family: 'IBM Plex Sans', size: 12 }, color: '#64748B' }
                        }
                    }
                }
            });

            // Livelihood Donut Chart
            const livelihoodCtx = document.getElementById('livelihoodChart').getContext('2d');
            livelihoodChart = new Chart(livelihoodCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Farmer', 'Fisherfolk', 'Farm Worker'],
                    datasets: [{
                        data: [28432, 8215, 16200],
                        backgroundColor: ['#2E7D32', '#00897B', '#4CAF50'],
                        borderWidth: 0,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { font: { family: 'IBM Plex Sans', size: 12 }, color: '#64748B', padding: 16, usePointStyle: true }
                        },
                        tooltip: {
                            backgroundColor: '#1A1A2E',
                            titleFont: { family: 'DM Sans', size: 13 },
                            bodyFont: { family: 'IBM Plex Sans', size: 12 },
                            padding: 12,
                            cornerRadius: 8
                        }
                    }
                }
            });

            // Gender Pie Chart
            const genderCtx = document.getElementById('genderChart').getContext('2d');
            genderChart = new Chart(genderCtx, {
                type: 'pie',
                data: {
                    labels: ['Male', 'Female'],
                    datasets: [{
                        data: [29847, 23000],
                        backgroundColor: ['#1976D2', '#E91E63'],
                        borderWidth: 0,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { font: { family: 'IBM Plex Sans', size: 12 }, color: '#64748B', padding: 16, usePointStyle: true }
                        },
                        tooltip: {
                            backgroundColor: '#1A1A2E',
                            titleFont: { family: 'DM Sans', size: 13 },
                            bodyFont: { family: 'IBM Plex Sans', size: 12 },
                            padding: 12,
                            cornerRadius: 8
                        }
                    }
                }
            });

            // Category Doughnut Chart
            const categoryCtx = document.getElementById('categoryChart').getContext('2d');
            categoryChart = new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: ['4Ps', 'IPs', 'PWD'],
                    datasets: [{
                        data: [18500, 8432, 25915],
                        backgroundColor: ['#F57C00', '#7B1FA2', '#00897B'],
                        borderWidth: 0,
                        hoverOffset: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { font: { family: 'IBM Plex Sans', size: 12 }, color: '#64748B', padding: 16, usePointStyle: true }
                        },
                        tooltip: {
                            backgroundColor: '#1A1A2E',
                            titleFont: { family: 'DM Sans', size: 13 },
                            bodyFont: { family: 'IBM Plex Sans', size: 12 },
                            padding: 12,
                            cornerRadius: 8
                        }
                    }
                }
            });
        }

        // Update municipalities based on province
        function updateMunicipalities() {
            const province = document.getElementById('provinceFilter').value;
            const municipalitySelect = document.getElementById('municipalityFilter');
            
            municipalitySelect.innerHTML = '<option value="">All Municipalities</option>';
            
            if (province && municipalitiesByProvince[province]) {
                municipalitiesByProvince[province].forEach(municipality => {
                    const option = document.createElement('option');
                    option.value = municipality.toLowerCase().replace(/\s+/g, '_');
                    option.textContent = municipality;
                    municipalitySelect.appendChild(option);
                });
            }
        }

        // Toggle filter
        function toggleFilter(type, value, element) {
            const index = activeFilters[type].indexOf(value);
            if (index > -1) {
                activeFilters[type].splice(index, 1);
                element.classList.remove('active');
            } else {
                activeFilters[type].push(value);
                element.classList.add('active');
            }
            updateCharts();
        }

        // Reset filters
        function resetFilters() {
            document.getElementById('livelihoodFilter').value = '';
            document.getElementById('provinceFilter').value = '';
            document.getElementById('municipalityFilter').value = '';
            
            activeFilters.gender = [];
            activeFilters.category = [];
            
            document.querySelectorAll('#genderToggles .toggle-btn, #categoryToggles .toggle-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            updateCharts();
        }

        // Update charts based on filters
        function updateCharts() {
            // Simulate filtered data (in real app, this would filter actual data)
            const hasGenderFilter = activeFilters.gender.length > 0;
            const hasCategoryFilter = activeFilters.category.length > 0;
            
            // Update stats (simulated)
            let multiplier = 1;
            if (hasGenderFilter) multiplier *= (activeFilters.gender.length / 2);
            if (hasCategoryFilter) multiplier *= (activeFilters.category.length / 3);
            
            const newTotal = Math.round(mockData.total * multiplier);
            document.getElementById('totalRegistered').textContent = newTotal.toLocaleString();
            document.getElementById('activeFarmers').textContent = Math.round(mockData.byLivelihood.farmer * multiplier).toLocaleString();
            document.getElementById('fisherfolk').textContent = Math.round(mockData.byLivelihood.fisherfolk * multiplier).toLocaleString();
            document.getElementById('farmWorkers').textContent = Math.round(mockData.byLivelihood.farm_worker * multiplier).toLocaleString();
        }

        // Mobile sidebar toggle
        document.getElementById('mobileToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        });

        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('open');
            this.classList.remove('show');
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
        });
    </script>
</body>
</html>
