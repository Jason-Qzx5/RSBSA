<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RSBSA Statistical Monitoring System')</title>
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/fontawesome.min.css') }}">
    <script>
        (function () {
            let theme = 'dark';

            try {
                const storedTheme = localStorage.getItem('rsbsa-theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                theme = storedTheme || (prefersDark ? 'dark' : 'light');
            } catch (error) {
                theme = 'dark';
            }

            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <style>
        :root {
            --primary-green: #32d39a;
            --primary-green-rgb: 50, 211, 154;
            --light-green: rgba(50, 211, 154, 0.14);
            --dark-green: #f2fbf7;
            --ink: #eef7f2;
            --soft-ink: #8ca29a;
            --surface: #091512;
            --surface-strong: #0f1d1a;
            --line: rgba(195, 224, 213, 0.12);
            --sidebar-width: 248px;
            --content-max-width: 1800px;
            --sidebar-bg-top: #18342d;
            --sidebar-bg-bottom: #10241f;
            --sidebar-card: rgba(255, 255, 255, 0.05);
            --sidebar-border: rgba(195, 224, 213, 0.1);
            --sidebar-text: rgba(232, 244, 239, 0.76);
            --sidebar-text-strong: #fbfffd;
            --sidebar-icon: rgba(215, 234, 228, 0.84);
            --sidebar-pill: linear-gradient(90deg, #202b3b 0%, #3f4756 100%);
            --sidebar-pill-blue: linear-gradient(90deg, #1b6f5f 0%, #2a9981 100%);
            --body-background:
                radial-gradient(circle at 18% 20%, rgba(51, 169, 146, 0.22), transparent 28%),
                radial-gradient(circle at 72% 64%, rgba(233, 163, 103, 0.12), transparent 24%),
                linear-gradient(180deg, #0b1714 0%, #10241d 44%, #0a1613 100%);
            --navbar-bg: rgba(14, 24, 21, 0.62);
            --panel-bg: rgba(27, 46, 39, 0.54);
            --panel-shadow: 0 22px 60px rgba(0, 0, 0, 0.22);
            --panel-shadow-hover: 0 28px 70px rgba(0, 0, 0, 0.28);
            --nav-shadow: 0 18px 45px rgba(0, 0, 0, 0.18);
            --form-label-color: #8ca29a;
            --input-bg: rgba(255, 255, 255, 0.045);
            --input-border: rgba(194, 221, 210, 0.12);
            --input-color: var(--ink);
            --input-disabled-bg: rgba(255, 255, 255, 0.03);
            --muted: #8ca29a;
            --dropdown-bg: rgba(15, 26, 23, 0.96);
            --dropdown-hover-bg: rgba(50, 211, 154, 0.12);
            --table-hover-bg: rgba(255, 255, 255, 0.05);
        }

        html[data-theme="dark"] {
            --primary-green: #32d39a;
            --primary-green-rgb: 50, 211, 154;
            --light-green: rgba(50, 211, 154, 0.14);
            --dark-green: #f2fbf7;
            --ink: #eef7f2;
            --soft-ink: #8ca29a;
            --surface: #091512;
            --surface-strong: #0f1d1a;
            --line: rgba(195, 224, 213, 0.12);
            --sidebar-bg-top: #18342d;
            --sidebar-bg-bottom: #10241f;
            --sidebar-card: rgba(255, 255, 255, 0.05);
            --sidebar-border: rgba(195, 224, 213, 0.1);
            --sidebar-text: rgba(232, 244, 239, 0.76);
            --sidebar-text-strong: #fbfffd;
            --sidebar-icon: rgba(215, 234, 228, 0.84);
            --body-background:
                radial-gradient(circle at 18% 20%, rgba(51, 169, 146, 0.22), transparent 28%),
                radial-gradient(circle at 72% 64%, rgba(233, 163, 103, 0.12), transparent 24%),
                linear-gradient(180deg, #0b1714 0%, #10241d 44%, #0a1613 100%);
            --navbar-bg: rgba(14, 24, 21, 0.62);
            --panel-bg: rgba(27, 46, 39, 0.54);
            --panel-shadow: 0 22px 60px rgba(0, 0, 0, 0.22);
            --panel-shadow-hover: 0 28px 70px rgba(0, 0, 0, 0.28);
            --nav-shadow: 0 18px 45px rgba(0, 0, 0, 0.18);
            --form-label-color: #8ca29a;
            --input-bg: rgba(255, 255, 255, 0.045);
            --input-border: rgba(194, 221, 210, 0.12);
            --input-color: #eef7f2;
            --input-disabled-bg: rgba(255, 255, 255, 0.03);
            --muted: #8ca29a;
            --dropdown-bg: rgba(15, 26, 23, 0.96);
            --dropdown-hover-bg: rgba(50, 211, 154, 0.12);
            --table-hover-bg: rgba(255, 255, 255, 0.05);
        }
        
        body {
            font-family: 'Segoe UI', 'Arial Narrow', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--body-background);
            min-height: 100vh;
            color: var(--ink);
            transition: background 0.25s ease, color 0.25s ease;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background:
                radial-gradient(circle at top left, rgba(89, 201, 167, 0.18), transparent 32%),
                linear-gradient(180deg, var(--sidebar-bg-top) 0%, var(--sidebar-bg-bottom) 100%);
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            box-shadow: 20px 0 50px rgba(0, 0, 0, 0.24);
            display: flex;
            flex-direction: column;
            padding: 18px 14px;
            border-right: 1px solid rgba(230, 245, 237, 0.08);
            backdrop-filter: blur(18px);
        }
        
        .sidebar-brand {
            padding: 8px 12px 18px;
            border-bottom: 0;
        }

        .sidebar-brand h4 {
            color: var(--sidebar-text-strong);
            font-weight: 600;
            margin: 0;
            font-size: 1.04rem;
            line-height: 1.35;
        }

        .sidebar-brand i {
            color: #e6d5a6;
            margin-right: 8px;
        }

        .sidebar-kicker {
            font-size: 0.73rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(221, 236, 255, 0.44);
            margin-bottom: 6px;
        }
        
        .sidebar-nav {
            padding: 8px 0 0;
            flex: 1;
        }

        .sidebar-group {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.045), rgba(255, 255, 255, 0.025));
            border: 1px solid var(--sidebar-border);
            border-radius: 18px;
            padding: 14px 10px;
            margin: 8px 0 14px;
            backdrop-filter: blur(14px);
        }

        .sidebar-group + .sidebar-group {
            margin-top: 0;
        }
        
        .sidebar-nav a {
            color: var(--sidebar-text);
            text-decoration: none;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s ease;
            border-left: 0;
            border-radius: 16px;
            font-size: 0.92rem;
            font-weight: 500;
            margin-bottom: 6px;
            position: relative;
            overflow: hidden;
        }
        
        .sidebar-nav a:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: var(--sidebar-text-strong);
        }
        
        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.08);
            color: var(--sidebar-text-strong);
            font-weight: 600;
        }
        
        .sidebar-nav a i {
            width: 22px;
            text-align: center;
            color: var(--sidebar-icon);
            font-size: 0.95rem;
        }

        .sidebar-nav a.active i {
            color: #ffffff;
        }

        .sidebar-nav a.active::before {
            content: "";
            position: absolute;
            inset: 6px auto 6px 6px;
            width: 34px;
            border-radius: 999px;
            background: var(--sidebar-pill);
            z-index: 0;
        }

        .sidebar-nav a.active::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 16px;
            background: linear-gradient(90deg, rgba(59, 68, 83, 0.92) 0%, rgba(60, 74, 88, 0.76) 62%, rgba(60, 74, 88, 0.12) 100%);
            z-index: -1;
        }

        .sidebar-nav a.active.sidebar-link-accent-blue::before {
            background: var(--sidebar-pill-blue);
        }

        .sidebar-nav a span,
        .sidebar-nav a i {
            position: relative;
            z-index: 1;
        }

        .sidebar-divider {
            border-color: rgba(180, 212, 255, 0.12);
            margin: 10px 12px 12px;
        }

        .sidebar-section-title {
            color: rgba(218, 233, 255, 0.42);
            font-size: 0.68rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 0 12px 10px;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .sidebar-toggle {
            display: none;
        }

        .theme-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            min-width: 132px;
            border-color: var(--input-border);
            color: var(--ink);
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(10px);
        }

        .theme-toggle:hover,
        .theme-toggle:focus {
            color: var(--ink);
            border-color: rgba(var(--primary-green-rgb), 0.34);
            background: rgba(var(--primary-green-rgb), 0.08);
        }

        .theme-toggle i {
            width: 16px;
        }

        .top-navbar {
            background: var(--navbar-bg);
            padding: 14px 24px;
            box-shadow: var(--nav-shadow);
            backdrop-filter: blur(18px);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid rgba(230, 245, 237, 0.08);
        }
        
        .top-navbar h5 {
            margin: 0;
            color: var(--dark-green);
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.01em;
        }

        .page-eyebrow {
            display: block;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--soft-ink);
            margin-bottom: 3px;
        }
        
        .user-dropdown {
            cursor: pointer;
        }

        .user-dropdown > a {
            color: var(--ink);
        }

        .user-dropdown > a:hover,
        .user-dropdown > a:focus {
            color: var(--ink);
        }
        
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #39d89d 0%, #e6cc88 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .navbar-search {
            width: min(350px, 100%);
        }

        .navbar-search .form-control {
            height: 54px;
            border-radius: 18px;
            padding-inline: 1.2rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(230, 245, 237, 0.1);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }

        .navbar-icon-btn {
            width: 54px;
            height: 54px;
            border-radius: 18px;
            border: 1px solid rgba(230, 245, 237, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: var(--ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            backdrop-filter: blur(10px);
        }

        .navbar-icon-btn .navbar-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: #ff915e;
            box-shadow: 0 0 0 4px rgba(255, 145, 94, 0.12);
        }
        
        .content-area {
            padding: 18px 22px 22px;
            width: 100%;
        }

        .content-inner {
            max-width: var(--content-max-width);
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            margin-bottom: 18px;
        }

        .page-header h1,
        .page-header h4 {
            margin: 0;
            color: var(--dark-green);
            font-weight: 700;
        }

        .page-header p {
            margin: 6px 0 0;
            color: var(--soft-ink);
            max-width: 780px;
        }
        
        .card {
            border: none;
            border-radius: 24px;
            box-shadow: var(--panel-shadow);
            transition: transform 0.2s, box-shadow 0.2s;
            background: var(--panel-bg);
            border: 1px solid rgba(230, 245, 237, 0.08);
            backdrop-filter: blur(18px);
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--panel-shadow-hover);
        }
        
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--line);
            padding: 16px 20px;
            font-weight: 600;
            color: var(--ink);
            letter-spacing: 0.01em;
        }
        
        .card-body {
            padding: 18px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(63, 97, 91, 0.76) 0%, rgba(42, 59, 52, 0.62) 100%);
            color: #fff;
            border-radius: 24px;
            padding: 1.5rem;
            margin-bottom: 18px;
            min-height: 154px;
            box-shadow: 0 24px 45px rgba(0, 0, 0, 0.18);
            border: 1px solid rgba(230, 245, 237, 0.08);
            backdrop-filter: blur(18px);
        }
        
        .stat-card h2 {
            margin: 0;
            font-size: clamp(1.8rem, 2.4vw, 2.35rem);
            font-weight: 700;
        }
        
        .stat-card p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .stat-card i {
            font-size: 1.6rem;
            opacity: 0.95;
            position: absolute;
            right: 22px;
            top: 22px;
            transform: none;
            width: 68px;
            height: 68px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(71, 227, 178, 0.08);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }
        
        .filter-section {
            background: var(--panel-bg);
            border-radius: 24px;
            padding: 16px 18px;
            margin-bottom: 18px;
            box-shadow: var(--panel-shadow);
            border: 1px solid rgba(230, 245, 237, 0.08);
            backdrop-filter: blur(18px);
        }
        
        .filter-section h6 {
            color: var(--dark-green);
            font-weight: 600;
            margin-bottom: 14px;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--form-label-color);
            font-size: 0.82rem;
            margin-bottom: 6px;
        }
        
        .form-select, .form-control {
            border-radius: 16px;
            border: 1px solid var(--input-border);
            padding: 0.7rem 0.9rem;
            background-color: var(--input-bg);
            color: #000;
        }

        .form-select:disabled,
        .form-control:disabled {
            background-color: var(--input-disabled-bg);
            color: var(--muted);
        }

        .form-select::placeholder,
        .form-control::placeholder {
            color: var(--muted);
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.15);
        }
        
        .btn-primary {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
        }
        
        .btn-primary:hover {
            background-color: var(--dark-green);
            border-color: var(--dark-green);
        }

        .btn,
        .btn-sm {
            border-radius: 14px;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }

        .table > :not(caption) > * > * {
            padding: 0.85rem 0.9rem;
        }

        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--ink);
            --bs-table-border-color: var(--line);
            --bs-table-hover-color: var(--ink);
            --bs-table-hover-bg: var(--table-hover-bg);
        }

        .dropdown-menu {
            background: #fff;
            border-color: var(--line);
            box-shadow: var(--panel-shadow);
        }

        .dropdown-item {
            color: #000;
        }

        .dropdown-item:hover,
        .dropdown-item:focus {
            background: rgba(50, 211, 154, 0.15);
            color: #000;
        }

        .dropdown-divider,
        hr {
            border-color: var(--line);
        }

        .bg-light {
            background-color: rgba(255, 255, 255, 0.04) !important;
        }

        html[data-theme="light"] .bg-light {
            background-color: #f8f9fa !important;
        }

        html[data-theme="dark"] .text-dark {
            color: var(--ink) !important;
        }

        html[data-theme="dark"] .table-light {
            --bs-table-bg: rgba(255, 255, 255, 0.05);
            --bs-table-color: var(--ink);
        }

        html[data-theme="dark"] .table-primary {
            --bs-table-bg: rgba(79, 211, 154, 0.12);
            --bs-table-color: var(--ink);
        }

        .text-muted {
            color: var(--muted) !important;
        }

        @media (min-width: 1400px) {
            .content-area {
                padding: 20px 24px 24px;
            }

            .chart-container {
                height: 330px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }

            .top-navbar {
                padding: 12px 16px;
            }

            .sidebar-toggle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .theme-toggle {
                min-width: auto;
                padding-inline: 0.8rem;
            }

            .content-area {
                padding: 14px;
            }

            .page-header {
                align-items: stretch;
                flex-direction: column;
                margin-bottom: 14px;
            }

            .stat-card {
                min-height: 132px;
            }
        }
    </style>
    @yield('styles')
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-kicker">Department of Agriculture</div>
            <h4><i class="fas fa-leaf"></i> RSBSA Operations</h4>
        </div>
        <nav class="sidebar-nav">
            <div class="sidebar-section-title">Workspace</div>
            <a href="{{ route('rsbsa.dashboard') }}" class="{{ request()->routeIs('rsbsa.dashboard') ? 'active' : '' }}">
                <i class="fas fa-border-all"></i><span>Dashboard</span>
            </a>
            <div class="sidebar-group">
                <a href="{{ route('rsbsa.commodity-statistics') }}" class="{{ request()->routeIs('rsbsa.commodity-statistics') ? 'active' : '' }}">
                    <i class="fas fa-seedling"></i><span>RSBSA_BasicCommodityStatistics</span>
                </a>
                <a href="{{ route('rsbsa.livestock-statistics') }}" class="{{ request()->routeIs('rsbsa.livestock-statistics') ? 'active' : '' }}">
                    <i class="fas fa-cow"></i><span>RSBSA_LiveStockStatistics</span>
                </a>
                <a href="{{ route('rsbsa.duplicates') }}" class="{{ request()->routeIs('rsbsa.duplicates') ? 'active' : '' }}">
                    <i class="fas fa-copy"></i><span>Duplicates</span>
                </a>
                <a href="{{ route('rsbsa.reports') }}" class="{{ request()->routeIs('rsbsa.reports') ? 'active sidebar-link-accent-blue' : '' }}">
                    <i class="fas fa-wallet"></i><span>Reports</span>
                </a>
                <a href="{{ route('home') }}">
                    <i class="fas fa-share-nodes"></i><span>Public Site</span>
                </a>
            </div>
            <a href="{{ route('user.files') }}">
                <i class="fas fa-clock"></i><span>Downloads</span>
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <nav class="top-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="page-eyebrow">Regional Field Operations</span>
                    <h5><i class="fas fa-database me-2"></i>RSBSA Statistical Monitoring System</h5>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="navbar-search d-none d-lg-block">
                    <input type="search" class="form-control" placeholder="Search anything...">
                </div>
                <button type="button" class="navbar-icon-btn d-none d-md-inline-flex" aria-label="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="navbar-badge"></span>
                </button>
                <button type="button" class="navbar-icon-btn d-none d-md-inline-flex" aria-label="Display settings">
                    <i class="fas fa-sun"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary theme-toggle" id="themeToggle" aria-pressed="false">
                    <i class="fas fa-moon" id="themeToggleIcon"></i>
                    <span class="d-none d-sm-inline" id="themeToggleLabel">Dark Mode</span>
                </button>
                <div class="dropdown user-dropdown">
                    <a class="d-flex align-items-center text-decoration-none" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar me-2">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="d-none d-md-inline">Administrator</span>
                        <i class="fas fa-chevron-down ms-2"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </nav>
        
        <div class="content-area">
            <div class="content-inner">
                @yield('content')
            </div>
        </div>
    </div>
    
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/chart.umd.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.querySelector('.sidebar');
            const themeToggle = document.getElementById('themeToggle');
            const themeToggleIcon = document.getElementById('themeToggleIcon');
            const themeToggleLabel = document.getElementById('themeToggleLabel');
            const root = document.documentElement;

            function currentTheme() {
                return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            }

            function syncThemeToggle(theme) {
                if (!themeToggle) {
                    return;
                }

                themeToggle.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
                themeToggleIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                themeToggleLabel.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
            }

            function applyTheme(theme, persist = true) {
                root.setAttribute('data-theme', theme);
                root.setAttribute('data-bs-theme', theme);

                if (persist) {
                    try {
                        localStorage.setItem('rsbsa-theme', theme);
                    } catch (error) {
                        // Ignore storage failures and keep the theme applied for this session.
                    }
                }

                syncThemeToggle(theme);
                window.dispatchEvent(new CustomEvent('rsbsa:theme-change', {
                    detail: { theme }
                }));
            }

            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function () {
                    sidebar.classList.toggle('show');
                });
            }

            syncThemeToggle(currentTheme());

            if (themeToggle) {
                themeToggle.addEventListener('click', function () {
                    applyTheme(currentTheme() === 'dark' ? 'light' : 'dark');
                });
            }
        });
    </script>
    @yield('scripts')
</body>
</html>
