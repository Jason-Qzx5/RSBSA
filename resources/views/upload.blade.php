@extends('layouts.main')

@section('content')
<div class="container">
    <h1 class="mb-4">Upload File</h1>
    
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('upload.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="file" class="form-label">Select File</label>
                    <input type="file" class="form-control" id="file" name="file" required>
                    <small class="text-muted">Maximum file size: 10MB</small>
                </div>
                <button type="submit" class="btn btn-primary">Upload</button>
                <a href="{{ route('rsbsa.dashboard') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
