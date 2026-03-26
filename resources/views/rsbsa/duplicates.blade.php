@extends('layouts.app')

@section('title', 'Duplicate Records - RSBSA Statistical Monitoring System')

@section('content')
<div class="page-header">
    <div>
        <h1 class="h3"><i class="fas fa-copy me-2"></i>Duplicate Records Management</h1>
        <p>View and resolve duplicate RSBSA numbers in the registry.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Total Duplicates</p>
                    <h2 class="mb-0">{{ $totalDuplicates }}</h2>
                </div>
                <i class="fas fa-copy fa-2x" style="opacity: 0.6;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, rgba(220,53,69,0.7) 0%, rgba(161,42,42,0.6) 100%);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Affected Records</p>
                    <h2 class="mb-0">{{ $duplicates->total() }}</h2>
                </div>
                <i class="fas fa-users fa-2x" style="opacity: 0.6;"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="mb-3"><i class="fas fa-filter me-2"></i>Filter by Name or RSBSA No</h6>
                <form method="GET" action="{{ route('rsbsa.duplicates') }}" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control" placeholder="Enter name or RSBSA number..." value="{{ $search }}">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                    </button>
                    @if($search)
                        <a href="{{ route('rsbsa.duplicates') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-list me-2"></i>Duplicate Records List</span>
        <small class="text-muted">Keep the most recent record, delete the older ones</small>
    </div>
    <div class="card-body">
        @if($duplicates->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h5>No Duplicate Records Found</h5>
                <p class="text-muted">All RSBSA numbers in the database are unique.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>RSBSA No</th>
                            <th>Name</th>
                            <th>Province</th>
                            <th>Municipality</th>
                            <th>Gender</th>
                            <th>Created At</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $currentRsbsa = '';
                        @endphp
                        @foreach($duplicates as $record)
                            @if($record->rsbsa_no !== $currentRsbsa)
                                @php $currentRsbsa = $record->rsbsa_no; @endphp
                                <tr class="table-warning">
                                    <td colspan="7" class="py-2">
                                        <strong><i class="fas fa-exclamation-triangle text-warning me-2"></i>RSBSA No: {{ $record->rsbsa_no }}</strong>
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td><span class="text-muted">{{ $record->rsbsa_no }}</span></td>
                                <td>{{ $record->first_name }} {{ $record->last_name }}</td>
                                <td>{{ $record->province }}</td>
                                <td>{{ $record->municipality }}</td>
                                <td>{{ $record->gender }}</td>
                                <td>{{ $record->created_at->format('M d, Y') }}</td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('rsbsa.duplicates.delete', $record->id) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this record?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            @if($duplicates->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <small class="text-muted">Showing {{ $duplicates->firstItem() }} to {{ $duplicates->lastItem() }} of {{ $duplicates->total() }} records</small>
                    {{ $duplicates->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <i class="fas fa-info-circle me-2"></i>How to Resolve Duplicates
    </div>
    <div class="card-body">
        <ol class="mb-0">
            <li>Each RSBSA number group shows all records with the same number</li>
            <li>Compare the records and decide which one to keep (usually the most recent)</li>
            <li>Click "Delete" on the records you want to remove</li>
            <li>Only one record per RSBSA number should remain in the system</li>
        </ol>
    </div>
</div>
@endsection
