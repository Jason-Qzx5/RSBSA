@extends('layouts.user')

@section('content')
<div class="container my-5">
    <h1 class="mb-4 text-center">Available Files</h1>
    
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($files->isEmpty())
        <div class="text-center py-5">
            <div style="font-size: 64px;">📂</div>
            <h3 class="mt-3">No Files Available</h3>
            <p class="text-muted">Check back later for available files.</p>
        </div>
    @else
        <div class="row">
            @foreach($files as $file)
                <div class="col-md-4 mb-4">
                    <div class="file-card p-4">
                        <div class="text-center mb-3">
                            <div style="font-size: 48px;">📄</div>
                        </div>
                        <h5 class="text-center text-truncate" title="{{ $file->file_name }}">{{ $file->file_name }}</h5>
                        <p class="text-muted text-center small">Uploaded: {{ $file->created_at->format('M d, Y') }}</p>
                        <div class="text-center">
                            <a href="{{ route('user.files.download', $file->id) }}" class="btn btn-primary">Download</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="text-center mt-4">
        <a href="/" class="btn btn-secondary">Back to Home</a>
    </div>
</div>
@endsection
