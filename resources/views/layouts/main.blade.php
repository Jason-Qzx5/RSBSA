<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-color: #ffffff;
            --text-color: #212529;
            --sidebar-bg: #343a40;
            --sidebar-text: #ffffff;
            --sidebar-hover: #495057;
            --card-bg: #ffffff;
            --border-color: #dee2e6;
        }
        [data-theme="dark"] {
            --bg-color: #1a1a1a;
            --text-color: #e0e0e0;
            --sidebar-bg: #1a1a1a;
            --sidebar-text: #e0e0e0;
            --sidebar-hover: #333333;
            --card-bg: #2d2d2d;
            --border-color: #444444;
        }
        body {
            min-height: 100vh;
            background-color: var(--bg-color);
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s;
        }
        .sidebar {
            min-height: 100vh;
            background-color: var(--sidebar-bg);
            transition: background-color 0.3s;
        }
        .sidebar a {
            color: var(--sidebar-text);
            text-decoration: none;
            padding: 12px 20px;
            display: block;
        }
        .sidebar a:hover {
            background-color: var(--sidebar-hover);
        }
        .sidebar a.active {
            background-color: #0d6efd;
        }
        .main-content {
            padding: 20px;
        }
        .card {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            transition: background-color 0.3s, border-color 0.3s;
        }
        .table {
            color: var(--text-color);
        }
        .form-control {
            background-color: var(--card-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }
        .form-select {
            background-color: var(--card-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }
        .theme-toggle {
            cursor: pointer;
            padding: 8px 16px;
            border-radius: 5px;
            background-color: transparent;
            border: 1px solid var(--sidebar-text);
            color: var(--sidebar-text);
            margin: 10px 20px;
        }
        .theme-toggle:hover {
            background-color: var(--sidebar-hover);
        }
    </style>
    @yield('styles')
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar">
                <h4 class="text-white p-3">Admin Panel</h4>
                <nav>
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                    <a href="{{ route('upload.form') }}" class="{{ request()->routeIs('upload.*') ? 'active' : '' }}">Upload</a>
                    <a href="{{ route('files.index') }}" class="{{ request()->routeIs('files.*') ? 'active' : '' }}">Files</a>
                    <hr class="text-white">
                    <a href="{{ route('home') }}" class="">View Public Site</a>
                </nav>
                <button class="theme-toggle" onclick="toggleTheme()">
                    <span id="theme-icon">🌙</span> <span id="theme-text">Dark Mode</span>
                </button>
            </div>
            <div class="col-md-10 main-content">
                @yield('content')
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            document.getElementById('theme-icon').textContent = newTheme === 'light' ? '🌙' : '☀️';
            document.getElementById('theme-text').textContent = newTheme === 'light' ? 'Dark Mode' : 'Light Mode';
        }
        
        // Load saved theme on page load
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            document.getElementById('theme-icon').textContent = savedTheme === 'light' ? '🌙' : '☀️';
            document.getElementById('theme-text').textContent = savedTheme === 'light' ? 'Dark Mode' : 'Light Mode';
        })();
    </script>
    @yield('scripts')
</body>
</html>
