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

@if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>{{ session('warning') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="mb-1" style="opacity: 0.8;">Duplicate Groups</p>
                    <h2 class="mb-0">{{ $totalDuplicates }}</h2>
                    @if($search)
                        <small style="opacity: 0.75;">{{ $visibleDuplicateGroups }} matching group(s)</small>
                    @endif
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
                    <h2 class="mb-0">{{ $totalDuplicateRecords }}</h2>
                    @if($search)
                        <small style="opacity: 0.75;">{{ $visibleDuplicateRecords }} matching record(s)</small>
                    @endif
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
                    @if($showAllDuplicates)
                        <input type="hidden" name="show" value="all">
                    @endif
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
        <div>
            <span><i class="fas fa-list me-2"></i>Duplicate Records List</span>
            <small class="d-block text-muted mt-1">
                @if($showAllDuplicates)
                    Displaying every duplicate record currently matching the filter.
                @else
                    Newest record is kept automatically when you use resolve.
                @endif
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($showAllDuplicates)
                <a href="{{ route('rsbsa.duplicates', array_filter(['search' => $search])) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-table-list me-1"></i>Paginated View
                </a>
            @else
                <a href="{{ route('rsbsa.duplicates', array_filter(['search' => $search, 'show' => 'all'])) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-layer-group me-1"></i>Display All Records
                </a>
            @endif
            <form method="POST" action="{{ route('rsbsa.duplicates.resolve') }}" onsubmit="return confirm('Resolve all duplicate groups? This will keep the newest record in each group and delete the older ones.');">
                @csrf
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="fas fa-bolt me-1"></i>Resolve All Duplicates
                </button>
            </form>
        </div>
    </div>
    <div class="card-body">
        @if($duplicates->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h5>{{ $search ? 'No Matching Duplicate Records Found' : 'No Duplicate Records Found' }}</h5>
                <p class="text-muted">
                    {{ $search ? 'No duplicate group matched your current search.' : 'All RSBSA numbers in the database are unique.' }}
                </p>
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
                            @php
                                $isNewGroup = $record->rsbsa_no !== $currentRsbsa;
                                $isKeepRecord = in_array($record->id, $keepRecordIds, true);
                            @endphp
                            @if($isNewGroup)
                                @php $currentRsbsa = $record->rsbsa_no; @endphp
                                <tr class="table-warning">
                                    <td colspan="7" class="py-2">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div>
                                                <strong><i class="fas fa-exclamation-triangle text-warning me-2"></i>RSBSA No: {{ $record->rsbsa_no }}</strong>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-2">
                                                    {{ $duplicateGroupSizes[$record->rsbsa_no] ?? 0 }} records
                                                </span>
                                            </div>
                                            <form method="POST" action="{{ route('rsbsa.duplicates.resolve-group') }}" class="d-inline" onsubmit="return confirm('Resolve this duplicate group? The newest record will be kept and the older ones will be deleted.');">
                                                @csrf
                                                <input type="hidden" name="rsbsa_no" value="{{ $record->rsbsa_no }}">
                                                <button type="submit" class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-check me-1"></i>Resolve Group
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td><span class="text-muted">{{ $record->rsbsa_no }}</span></td>
                                <td>
                                    {{ $record->first_name }} {{ $record->last_name }}
                                    @if($isKeepRecord)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle ms-2">Keep</span>
                                    @endif
                                </td>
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
            
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                @if($showAllDuplicates)
                    <small class="text-muted">Showing all {{ $duplicates->total() }} duplicate records across {{ $visibleDuplicateGroups }} group(s)</small>
                @else
                    <small class="text-muted">Showing {{ $duplicates->firstItem() }} to {{ $duplicates->lastItem() }} of {{ $duplicates->total() }} duplicate records</small>
                    @if($duplicates->hasPages())
                        {{ $duplicates->links() }}
                    @endif
                @endif
            </div>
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
            <li>The first row in each group is the newest record and is marked as Keep</li>
            <li>Use Resolve Group or Resolve All Duplicates to remove older records faster</li>
            <li>You can still delete one record at a time when you need manual control</li>
        </ol>
    </div>
</div>
@endsection
