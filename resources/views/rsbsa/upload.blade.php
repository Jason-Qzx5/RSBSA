@extends('layouts.app')

@section('title', 'Upload Data - RSBSA Statistical Monitoring System')

@section('content')
<div class="page-header">
    <div>
        <h1 class="h3">Upload RSBSA Data</h1>
        <p>Import CSV records, keep Excel files in upload history, and monitor validation and upload progress before data reaches the dashboard.</p>
    </div>
</div>

<div class="row g-3 align-items-start">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-upload me-2"></i> Upload Center
            </div>
            <div class="card-body">
                <div id="uploadAlert"></div>

                <form action="{{ route('rsbsa.upload.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                    @csrf

                    <div class="mb-4">
                        <label class="form-label">Select File</label>
                        <div class="upload-area p-5 text-center border-2 border-dashed rounded-3" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                            <p class="mb-1 text-muted">Drag and drop a CSV, TXT, XLS, or XLSX file here</p>
                            <input type="file" class="form-control" id="file" name="file" accept=".csv,.txt,.xls,.xlsx" required hidden>
                            <button type="button" class="btn btn-outline-primary mt-2" id="browseBtn">
                                Browse Files
                            </button>
                            <p class="mt-3 mb-0 text-muted small">Maximum size: 50MB. CSV/TXT can be imported directly; Excel files are stored in history.</p>
                        </div>
                        <div id="fileInfo" class="mt-3 d-none">
                            <div class="d-flex align-items-center p-3 bg-light rounded-4">
                                <i class="fas fa-file-excel fa-2x text-success me-3"></i>
                                <div class="flex-grow-1">
                                    <strong id="fileName">filename.csv</strong>
                                    <br>
                                    <small class="text-muted" id="fileSize">0 KB</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="clearFileBtn">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Data Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Add notes about this upload batch..."></textarea>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Import Mode</label>
                            <select class="form-select" name="import_mode" id="import_mode">
                                <option value="replace">Replace current registry</option>
                                <option value="merge">Merge and update existing records</option>
                            </select>
                            <small class="text-muted">Use merge mode when a new annual or category report should update existing beneficiaries instead of deleting old records.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Report Type</label>
                            <select class="form-select" name="report_profile" id="report_profile">
                                <option value="full_registry">Full registry report</option>
                                <option value="livelihood_update">Farmers, fisherfolk, farm workers, and agripreneurs</option>
                                <option value="ip_update">Registered Indigenous Peoples beneficiaries</option>
                                <option value="four_ps_update">Pantawid Pamilyang Pilipino Program beneficiaries</option>
                                <option value="pwd_update">PWD beneficiary update</option>
                            </select>
                            <small class="text-muted">Report type controls which beneficiary fields are updated when merge mode is selected.</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="import_data" name="import_data" value="1" checked>
                            <label class="form-check-label" for="import_data">
                                <strong>Import beneficiaries to the statistics database</strong>
                            </label>
                        </div>
                        <small class="text-muted">If the file is Excel, the upload will still be stored but not imported automatically.</small>
                    </div>

                    <div class="mb-4 d-none" id="progressWrapper">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="small text-muted">Upload progress</span>
                            <span class="small text-muted" id="progressLabel">0%</span>
                        </div>
                        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" id="uploadProgressBar" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary" id="uploadBtn">
                            <i class="fas fa-upload me-1"></i> Upload Data
                        </button>
                        <a href="{{ route('rsbsa.dashboard') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-shield-alt me-2"></i> Validation Guide
            </div>
            <div class="card-body">
                <div class="small text-muted d-grid gap-3">
                    <div>
                        <strong class="d-block text-dark mb-1">Allowed file types</strong>
                        CSV, TXT, XLS, and XLSX.
                    </div>
                    <div>
                        <strong class="d-block text-dark mb-1">Size validation</strong>
                        Files larger than 50MB are blocked before upload starts.
                    </div>
                    <div>
                        <strong class="d-block text-dark mb-1">Required data headers</strong>
                        rsbsa_no, first_name, last_name, ext_name, farmer_address_bgy, farmer_address_mun, farmer_address_prv, birthday, gender, farmer, farmworker, fisherfolk, IP, PWD, 4Ps, AGRIYOUTH
                    </div>
                    <div>
                        <strong class="d-block text-dark mb-1">Update workflow</strong>
                        Choose <em>Merge and update existing records</em> for yearly or category-specific reports so matching beneficiaries are updated instead of removed.
                    </div>
                    <div>
                        <strong class="d-block text-dark mb-1">Supported update reports</strong>
                        Indigenous Peoples, 4Ps, PWD, and livelihood/crop update files can now be merged into the current registry.
                    </div>
                    <div>
                        <strong class="d-block text-dark mb-1">Commodity row files</strong>
                        CSV files with `cropname` and `crop_area` columns are also supported, and repeated crop rows for the same RSBSA number are combined into one beneficiary record.
                    </div>
                    <div>
                        <strong class="d-block text-dark mb-1">Upload status</strong>
                        Each file is tracked as uploaded, imported, stored only, or failed.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-history me-2"></i> Upload History
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>File Name</th>
                                <th>Uploaded</th>
                                <th>Status</th>
                                <th>Records</th>
                                <th>Size</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="uploadHistoryTable">
                            @forelse($uploadHistory as $file)
                                <tr>
                                    <td>{{ $file->file_name }}</td>
                                    <td>{{ $file->created_at?->format('M d, Y H:i') }}</td>
                                    <td><span class="badge text-bg-{{ $file->status === 'failed' ? 'danger' : ($file->status === 'imported' ? 'success' : 'secondary') }}">{{ ucfirst(str_replace('_', ' ', $file->status ?? 'uploaded')) }}</span></td>
                                    <td>{{ $file->imported_records ?? 0 }}</td>
                                    <td>{{ $file->file_size ? number_format($file->file_size / 1024, 2) . ' KB' : '-' }}</td>
                                    <td>
                                        <a href="{{ route('rsbsa.upload.download', $file->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No uploads recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    .border-dashed {
        border-style: dashed !important;
    }

    .upload-area {
        min-height: 250px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        border-color: #dee2e6;
        background: #f8f9fa;
        cursor: pointer;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }

    .upload-area.is-dragover {
        border-color: #198754;
        background: #d1e7dd;
    }

    html[data-theme="dark"] .upload-area {
        border-color: rgba(146, 186, 169, 0.2);
        background: rgba(8, 13, 13, 0.86);
    }

    html[data-theme="dark"] .upload-area.is-dragover {
        border-color: rgba(86, 217, 166, 0.42);
        background: rgba(86, 217, 166, 0.14);
    }
</style>
@endsection

@section('scripts')
<script>
    const uploadForm = document.getElementById('uploadForm');
    const fileInput = document.getElementById('file');
    const uploadArea = document.getElementById('uploadArea');
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const uploadBtn = document.getElementById('uploadBtn');
    const browseBtn = document.getElementById('browseBtn');
    const clearFileBtn = document.getElementById('clearFileBtn');
    const uploadAlert = document.getElementById('uploadAlert');
    const progressWrapper = document.getElementById('progressWrapper');
    const uploadProgressBar = document.getElementById('uploadProgressBar');
    const progressLabel = document.getElementById('progressLabel');
    const uploadHistoryTable = document.getElementById('uploadHistoryTable');

    const allowedExtensions = ['csv', 'txt', 'xls', 'xlsx'];
    const maxFileSize = 50 * 1024 * 1024;

    function showAlert(type, message) {
        uploadAlert.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }

    function formatFileSize(size) {
        if (!size) {
            return '0 KB';
        }

        return `${(size / 1024).toFixed(2)} KB`;
    }

    function updateFilePreview(file) {
        fileName.textContent = file.name;
        fileSize.textContent = formatFileSize(file.size);
        uploadArea.classList.add('d-none');
        fileInfo.classList.remove('d-none');
    }

    function resetFilePreview() {
        fileInput.value = '';
        uploadArea.classList.remove('d-none');
        fileInfo.classList.add('d-none');
    }

    function validateFile(file) {
        const extension = file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(extension)) {
            throw new Error('Invalid file type. Please upload a CSV, TXT, XLS, or XLSX file.');
        }

        if (file.size > maxFileSize) {
            throw new Error('File exceeds the 50MB limit.');
        }
    }

    function prependHistoryRow(history) {
        const badge = history.status === 'failed'
            ? 'danger'
            : (history.status === 'imported' ? 'success' : 'secondary');

        const row = `
            <tr>
                <td>${history.file_name}</td>
                <td>${new Date(history.created_at).toLocaleString()}</td>
                <td><span class="badge text-bg-${badge}">${history.status.replaceAll('_', ' ')}</span></td>
                <td>${history.imported_records ?? 0}</td>
                <td>${history.file_size ? formatFileSize(history.file_size) : '-'}</td>
                <td><a href="{{ url('/rsbsa/upload') }}/${history.id}/download" class="btn btn-sm btn-outline-primary"><i class="fas fa-download"></i></a></td>
            </tr>
        `;

        const emptyRow = uploadHistoryTable.querySelector('td[colspan="6"]');
        if (emptyRow) {
            uploadHistoryTable.innerHTML = row;
            return;
        }

        uploadHistoryTable.insertAdjacentHTML('afterbegin', row);
    }

    browseBtn.addEventListener('click', () => fileInput.click());
    clearFileBtn.addEventListener('click', resetFilePreview);

    fileInput.addEventListener('change', () => {
        if (!fileInput.files.length) {
            return;
        }

        try {
            validateFile(fileInput.files[0]);
            updateFilePreview(fileInput.files[0]);
        } catch (error) {
            resetFilePreview();
            showAlert('danger', error.message);
        }
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        uploadArea.addEventListener(eventName, (event) => {
            event.preventDefault();
            uploadArea.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        uploadArea.addEventListener(eventName, (event) => {
            event.preventDefault();
            uploadArea.classList.remove('is-dragover');
        });
    });

    uploadArea.addEventListener('drop', (event) => {
        if (!event.dataTransfer.files.length) {
            return;
        }

        fileInput.files = event.dataTransfer.files;
        fileInput.dispatchEvent(new Event('change'));
    });

    uploadForm.addEventListener('submit', (event) => {
        event.preventDefault();

        if (!fileInput.files.length) {
            showAlert('danger', 'Please choose a file before uploading.');
            return;
        }

        try {
            validateFile(fileInput.files[0]);
        } catch (error) {
            showAlert('danger', error.message);
            return;
        }

        uploadBtn.disabled = true;
        progressWrapper.classList.remove('d-none');
        uploadProgressBar.style.width = '0%';
        progressLabel.textContent = '0%';

        const xhr = new XMLHttpRequest();
        xhr.open('POST', uploadForm.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('input[name="_token"]').value);

        xhr.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) {
                return;
            }

            const percentage = Math.round((progressEvent.loaded / progressEvent.total) * 100);
            uploadProgressBar.style.width = `${percentage}%`;
            progressLabel.textContent = `${percentage}%`;
        });

        xhr.onreadystatechange = () => {
            if (xhr.readyState !== XMLHttpRequest.DONE) {
                return;
            }

            uploadBtn.disabled = false;

            if (xhr.status >= 200 && xhr.status < 300) {
                const payload = JSON.parse(xhr.responseText);
                showAlert('success', payload.message);
                if (payload.history) {
                    prependHistoryRow(payload.history);
                }
                uploadForm.reset();
                resetFilePreview();
                uploadProgressBar.style.width = '100%';
                progressLabel.textContent = '100%';
                return;
            }

            try {
                const payload = JSON.parse(xhr.responseText);
                showAlert('danger', payload.message || payload.error || 'Upload failed.');
            } catch (error) {
                showAlert('danger', 'Upload failed. Please try again.');
            }
        };

        xhr.send(new FormData(uploadForm));
    });
</script>
@endsection
