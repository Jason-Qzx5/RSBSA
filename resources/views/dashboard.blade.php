@extends('layouts.main')

@section('content')
<div class="container">
    <h1 class="mb-4">Admin Dashboard</h1>
    <p class="lead">Welcome to the Admin Dashboard!</p>
    
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Files</h5>
                    <h2 class="mb-0">{{ \App\Models\File::count() }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Uploads</h5>
                    <h2 class="mb-0">{{ \App\Models\File::count() }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Latest Upload</h5>
                    <h6 class="mb-0">
                        @if(\App\Models\File::latest()->first())
                            {{ \App\Models\File::latest()->first()->file_name }}
                        @else
                            No files yet
                        @endif
                    </h6>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Quick Actions</h5>
                    <a href="{{ route('upload.form') }}" class="btn btn-primary">Upload File</a>
                    <a href="{{ route('files.index') }}" class="btn btn-secondary">View Files</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Uploads</h5>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>File Name</th>
                                <th>Date Uploaded</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(\App\Models\File::latest()->take(5)->get() as $file)
                                <tr>
                                    <td>{{ $file->id }}</td>
                                    <td>{{ $file->file_name }}</td>
                                    <td>{{ $file->created_at->format('Y-m-d H:i:s') }}</td>
                                    <td>
                                        <a href="{{ route('files.download', $file->id) }}" class="btn btn-sm btn-success">Download</a>
                                        <form action="{{ route('files.delete', $file->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center">No files uploaded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    @if(\App\Models\File::count() > 5)
                        <div class="text-center">
                            <a href="{{ route('files.index') }}" class="btn btn-link">View all files</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
