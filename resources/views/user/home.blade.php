@extends('layouts.user')

@section('content')
<div class="hero-section text-center">
    <div class="container">
        <h1 class="display-4">Welcome to File Download Center</h1>
        <p class="lead">Download available files easily and quickly</p>
        <a href="/files" class="btn btn-light btn-lg mt-3">Browse Files</a>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="file-card p-4 text-center">
                <div class="file-icon">📁</div>
                <h5 class="mt-3">Easy Access</h5>
                <p class="text-muted">Simply browse and download files with one click</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="file-card p-4 text-center">
                <div class="file-icon">⚡</div>
                <h5 class="mt-3">Fast Download</h5>
                <p class="text-muted">Get your files quickly with optimized downloads</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="file-card p-4 text-center">
                <div class="file-icon">🔒</div>
                <h5 class="mt-3">Secure Files</h5>
                <p class="text-muted">All files are securely stored and available</p>
            </div>
        </div>
    </div>
</div>
@endsection
