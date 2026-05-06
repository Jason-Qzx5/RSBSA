@extends('layouts.main')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Admin Upload Center</h1>
            <p class="text-muted mb-0">Upload new registry reports, merge annual beneficiary updates, and keep the registry current without losing older matched records.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Admin</a>
            <a href="{{ route('files.index') }}" class="btn btn-outline-primary">View Files</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3 align-items-start">
        <div class="col-xl-8">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Upload and Update Registry</div>
                <div class="card-body">
                    <div id="uploadAlert"></div>

                    <form action="{{ route('upload.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label">Select File or Files</label>
                            <div class="upload-area p-4 text-center border-2 border-dashed rounded-3" id="uploadArea">
                                <div class="upload-icon mb-3">CSV</div>
                                <p class="mb-1 text-muted">Drag and drop one or more CSV, TXT, XLS, or XLSX files here</p>
                                <input type="file" class="form-control" id="files" name="files[]" accept=".csv,.txt,.xls,.xlsx" hidden multiple>
                                <button type="button" class="btn btn-primary mt-2" id="browseBtn">Browse Files</button>
                                <p class="mt-3 mb-0 text-muted small">Maximum size: {{ $uploadMaxMb }}MB per file. CSV and TXT files can be imported directly. Excel files are stored in history for reference.</p>
                            </div>

                            <div id="fileInfo" class="mt-3 d-none">
                                <div class="d-flex align-items-center p-3 rounded-3 file-preview">
                                    <div class="file-badge me-3">FILE</div>
                                    <div class="flex-grow-1">
                                        <strong id="fileSummary">0 files selected</strong>
                                        <div class="small text-muted mt-1" id="fileSummaryMeta">Ready for bulk upload</div>
                                        <div class="small mt-2" id="fileList"></div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="clearFileBtn">Remove</button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Data Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Example: 2026 Indigenous Peoples update for Bukidnon and neighboring municipalities"></textarea>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Import Mode</label>
                                <select class="form-select" name="import_mode" id="import_mode">
                                    <option value="replace">Replace current registry</option>
                                    <option value="merge">Merge and update existing records</option>
                                </select>
                                <small class="text-muted">Choose merge to update matched beneficiaries instead of deleting the current registry first. Bulk live import supports merge mode only.</small>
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
                                <small class="text-muted">This tells the importer which beneficiary flags and livelihood fields should be refreshed from the new report.</small>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="import_data" name="import_data" value="1" checked>
                                <label class="form-check-label" for="import_data">
                                    <strong>Import beneficiaries into the live registry</strong>
                                </label>
                            </div>
                            <small class="text-muted">Leave this checked when you want the new report to update records immediately after upload.</small>
                        </div>

                        <div class="mb-4 d-none upload-progress-panel" id="progressWrapper">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                <div>
                                    <span class="small text-muted d-block" id="uploadStageLabel">Preparing upload</span>
                                    <strong id="uploadProgressMeta">Waiting for transfer...</strong>
                                </div>
                                <span class="small text-muted" id="progressLabel">0%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" id="uploadProgressBar" style="width: 0%"></div>
                            </div>
                            <div class="upload-telemetry mt-3">
                                <div>
                                    <span>Uploaded</span>
                                    <strong id="uploadBytes">0 KB / 0 KB</strong>
                                </div>
                                <div>
                                    <span>Speed</span>
                                    <strong id="uploadSpeed">0 KB/s</strong>
                                </div>
                                <div>
                                    <span>ETA</span>
                                    <strong id="uploadEta">Calculating...</strong>
                                </div>
                                <div>
                                    <span>Elapsed</span>
                                    <strong id="uploadElapsed">0s</strong>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary" id="uploadBtn">Upload Data</button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Update Rules</div>
                <div class="card-body small text-muted d-grid gap-3">
                    <div>
                        <strong class="d-block text-body mb-1">When to use merge</strong>
                        Use merge for new yearly or category reports so a person like Jason Quiritan can be updated from not-PWD to PWD, or from non-farmer to farmer with crops, without losing the original matched record.
                    </div>
                    <div>
                        <strong class="d-block text-body mb-1">Matching logic</strong>
                        The updater checks `rsbsa_no` first, then falls back to beneficiary identity and location fields when needed.
                    </div>
                    <div>
                        <strong class="d-block text-body mb-1">Supported update reports</strong>
                        Full registry, livelihood updates, Indigenous Peoples, 4Ps, and PWD reports are all supported in merge mode.
                    </div>
                    <div>
                        <strong class="d-block text-body mb-1">Commodity updates</strong>
                        If the uploaded file contains commodity columns such as `abaca`, `banana`, or `cacao`, or uses row-based `cropname` and `crop_area` columns, those crop values are merged into the beneficiary record.
                    </div>
                    <div>
                        <strong class="d-block text-body mb-1">Allowed files</strong>
                        CSV, TXT, XLS, and XLSX up to {{ $uploadMaxMb }}MB per file.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Recent Upload History</div>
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
                                            <a href="{{ route('files.download', $file->id) }}" class="btn btn-sm btn-outline-primary">Download</a>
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
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="uploadToast" class="toast align-items-center border-0" role="status" aria-live="polite" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="uploadToastBody"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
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
        min-height: 240px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        border-color: var(--border-color);
        background: color-mix(in srgb, var(--card-bg) 92%, #eef7f2 8%);
        cursor: pointer;
        transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
    }

    .upload-area.is-dragover {
        border-color: #198754;
        background: #dff3e8;
        transform: translateY(-1px);
    }

    .upload-icon,
    .file-badge {
        width: 56px;
        height: 56px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 16px;
        background: linear-gradient(135deg, #1f7a45, #7fbf7a);
        color: #fff;
        font-weight: 700;
        letter-spacing: 0.06em;
    }

    .file-preview {
        background: color-mix(in srgb, var(--card-bg) 90%, #eef7f2 10%);
        border: 1px solid var(--border-color);
    }

    .upload-progress-panel {
        padding: 1rem;
        border: 1px solid var(--border-color);
        border-radius: 1rem;
        background: color-mix(in srgb, var(--card-bg) 92%, #eef7f2 8%);
    }

    .upload-progress-panel .progress {
        height: 1rem;
    }

    .upload-telemetry {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .upload-telemetry div {
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: 0.8rem;
        background: color-mix(in srgb, var(--card-bg) 95%, #eef7f2 5%);
    }

    .upload-telemetry span,
    .upload-telemetry strong {
        display: block;
    }

    .upload-telemetry span {
        color: var(--bs-secondary-color);
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.2rem;
    }

    .upload-telemetry strong {
        font-size: 0.86rem;
    }

    #fileList {
        display: grid;
        gap: 0.2rem;
    }

    #uploadToast.toast.text-bg-success,
    #uploadToast.toast.text-bg-danger {
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.18);
    }

    @media (max-width: 767px) {
        .upload-telemetry {
            grid-template-columns: 1fr 1fr;
        }
    }
</style>
@endsection

@section('scripts')
<script>
    const uploadForm = document.getElementById('uploadForm');
    const fileInput = document.getElementById('files');
    const uploadArea = document.getElementById('uploadArea');
    const fileInfo = document.getElementById('fileInfo');
    const fileSummary = document.getElementById('fileSummary');
    const fileSummaryMeta = document.getElementById('fileSummaryMeta');
    const fileList = document.getElementById('fileList');
    const uploadBtn = document.getElementById('uploadBtn');
    const browseBtn = document.getElementById('browseBtn');
    const clearFileBtn = document.getElementById('clearFileBtn');
    const uploadAlert = document.getElementById('uploadAlert');
    const progressWrapper = document.getElementById('progressWrapper');
    const uploadProgressBar = document.getElementById('uploadProgressBar');
    const progressLabel = document.getElementById('progressLabel');
    const uploadStageLabel = document.getElementById('uploadStageLabel');
    const uploadProgressMeta = document.getElementById('uploadProgressMeta');
    const uploadBytes = document.getElementById('uploadBytes');
    const uploadSpeed = document.getElementById('uploadSpeed');
    const uploadEta = document.getElementById('uploadEta');
    const uploadElapsed = document.getElementById('uploadElapsed');
    const uploadHistoryTable = document.getElementById('uploadHistoryTable');
    const importModeInput = document.getElementById('import_mode');
    const importDataInput = document.getElementById('import_data');
    const uploadToastElement = document.getElementById('uploadToast');
    const uploadToastBody = document.getElementById('uploadToastBody');
    const uploadToast = bootstrap.Toast.getOrCreateInstance(uploadToastElement, {
        delay: 4500,
    });
    const defaultUploadBtnHtml = uploadBtn.innerHTML;

    const allowedExtensions = ['csv', 'txt', 'xls', 'xlsx'];
    const uploadMaxMb = @json($uploadMaxMb);
    const maxFileSize = uploadMaxMb * 1024 * 1024;
    let processingTimer = null;

    function showAlert(type, message) {
        uploadAlert.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }

    function showPopup(type, message) {
        uploadToastElement.className = `toast align-items-center border-0 text-bg-${type}`;
        uploadToastBody.textContent = message;
        uploadToast.show();
    }

    function formatFileSize(size) {
        if (!size) {
            return '0 KB';
        }

        const kb = Number(size) / 1024;

        if (kb < 1024) {
            return `${kb.toFixed(2)} KB`;
        }

        const mb = kb / 1024;

        if (mb < 1024) {
            return `${mb.toFixed(2)} MB`;
        }

        return `${(mb / 1024).toFixed(2)} GB`;
    }

    function formatSpeed(bytesPerSecond) {
        return `${formatFileSize(bytesPerSecond)}/s`;
    }

    function formatDuration(seconds) {
        if (!Number.isFinite(seconds) || seconds < 0) {
            return 'Calculating...';
        }

        const totalSeconds = Math.max(0, Math.round(seconds));
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const remainingSeconds = totalSeconds % 60;

        if (hours > 0) {
            return `${hours}h ${minutes}m ${remainingSeconds}s`;
        }

        if (minutes > 0) {
            return `${minutes}m ${remainingSeconds}s`;
        }

        return `${remainingSeconds}s`;
    }

    function resetFileState() {
        fileInput.value = '';
        fileSummary.textContent = '0 files selected';
        fileSummaryMeta.textContent = 'Ready for bulk upload';
        fileList.innerHTML = '';
        fileInfo.classList.add('d-none');
        uploadArea.classList.remove('d-none');
    }

    function setFileState(files) {
        const visibleFiles = files.slice(0, 6);
        const extraCount = files.length - visibleFiles.length;

        fileSummary.textContent = `${files.length} file${files.length === 1 ? '' : 's'} selected`;
        fileSummaryMeta.textContent = `${formatFileSize(files.reduce((total, file) => total + file.size, 0))} total`;
        fileList.innerHTML = visibleFiles.map((file) => `
            <div>${file.name} <span class="text-muted">(${formatFileSize(file.size)})</span></div>
        `).join('') + (extraCount > 0 ? `<div class="text-muted">+ ${extraCount} more file${extraCount === 1 ? '' : 's'}</div>` : '');
        fileInfo.classList.remove('d-none');
        uploadArea.classList.add('d-none');
    }

    function validateFile(file) {
        const extension = file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(extension)) {
            throw new Error('Invalid file type. Please upload a CSV, TXT, XLS, or XLSX file.');
        }

        if (file.size > maxFileSize) {
            throw new Error(`File is too large. The maximum supported file size is ${uploadMaxMb}MB.`);
        }
    }

    function validateFiles(files) {
        if (!files.length) {
            throw new Error('Please choose at least one file before uploading.');
        }

        files.forEach(validateFile);
    }

    function appendHistoryRow(history) {
        const statusTone = history.status === 'failed'
            ? 'danger'
            : (history.status === 'imported' ? 'success' : 'secondary');
        const uploadedAt = history.created_at ? new Date(history.created_at).toLocaleString() : 'Just now';

        const row = `
            <tr>
                <td>${history.file_name}</td>
                <td>${uploadedAt}</td>
                <td><span class="badge text-bg-${statusTone}">${(history.status ?? 'uploaded').replaceAll('_', ' ')}</span></td>
                <td>${history.imported_records ?? 0}</td>
                <td>${history.file_size ? formatFileSize(history.file_size) : '-'}</td>
                <td><a href="{{ url('/admin/files') }}/${history.id}/download" class="btn btn-sm btn-outline-primary">Download</a></td>
            </tr>
        `;

        const emptyRow = uploadHistoryTable.querySelector('td[colspan="6"]');

        if (emptyRow) {
            uploadHistoryTable.innerHTML = row;
            return;
        }

        uploadHistoryTable.insertAdjacentHTML('afterbegin', row);
    }

    function appendHistoryRows(histories) {
        [...histories].reverse().forEach((history) => appendHistoryRow(history));
    }

    function setProgressState({
        visible,
        value = 0,
        label = '0%',
        stage = 'Preparing upload',
        meta = 'Waiting for transfer...',
        loaded = 0,
        total = 0,
        speed = 0,
        eta = null,
        elapsed = 0,
        processing = false,
    }) {
        progressWrapper.classList.toggle('d-none', !visible);
        progressWrapper.setAttribute('aria-hidden', visible ? 'false' : 'true');
        uploadProgressBar.style.width = `${value}%`;
        uploadProgressBar.setAttribute('aria-valuenow', String(value));
        uploadProgressBar.classList.toggle('progress-bar-animated', processing || value < 100);
        uploadProgressBar.classList.toggle('progress-bar-striped', processing || value < 100);
        progressLabel.textContent = label;
        uploadStageLabel.textContent = stage;
        uploadProgressMeta.textContent = meta;
        uploadBytes.textContent = `${formatFileSize(loaded)} / ${formatFileSize(total)}`;
        uploadSpeed.textContent = speed > 0 ? formatSpeed(speed) : '0 KB/s';
        uploadEta.textContent = eta === null ? 'Calculating...' : formatDuration(eta);
        uploadElapsed.textContent = formatDuration(elapsed);
    }

    function setUploadingState(isUploading, label = 'Uploading...') {
        uploadBtn.disabled = isUploading;
        browseBtn.disabled = isUploading;
        clearFileBtn.disabled = isUploading;
        fileInput.disabled = isUploading;
        importModeInput.disabled = isUploading;
        importDataInput.disabled = isUploading;
        uploadBtn.innerHTML = isUploading ? `<span class="spinner-border spinner-border-sm me-1"></span>${label}` : defaultUploadBtnHtml;
    }

    function stopProcessingTimer() {
        if (processingTimer) {
            clearInterval(processingTimer);
            processingTimer = null;
        }
    }

    function startProcessingTimer(uploadStartedAt, uploadedBytes) {
        stopProcessingTimer();
        const processingStartedAt = performance.now();

        processingTimer = setInterval(() => {
            const elapsed = (performance.now() - uploadStartedAt) / 1000;
            const processingElapsed = (performance.now() - processingStartedAt) / 1000;
            setUploadingState(true, 'Processing...');
            setProgressState({
                visible: true,
                value: 100,
                label: '100%',
                stage: 'Upload complete. Importing records...',
                meta: `Server processing for ${formatDuration(processingElapsed)}. Keep this page open.`,
                loaded: uploadedBytes,
                total: uploadedBytes,
                speed: 0,
                eta: 0,
                elapsed,
                processing: true,
            });
            uploadEta.textContent = 'Processing...';
        }, 1000);
    }

    browseBtn.addEventListener('click', (event) => {
        event.stopPropagation();
        fileInput.click();
    });
    uploadArea.addEventListener('click', () => fileInput.click());
    clearFileBtn.addEventListener('click', (event) => {
        event.stopPropagation();
        resetFileState();
    });

    fileInput.addEventListener('change', (event) => {
        const files = Array.from(event.target.files || []);

        if (!files.length) {
            resetFileState();
            return;
        }

        try {
            validateFiles(files);
            setFileState(files);
        } catch (error) {
            resetFileState();
            showAlert('danger', error.message);
        }
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        uploadArea.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            uploadArea.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        uploadArea.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            uploadArea.classList.remove('is-dragover');
        });
    });

    uploadArea.addEventListener('drop', (event) => {
        const files = Array.from(event.dataTransfer.files || []);

        if (!files.length) {
            return;
        }

        fileInput.files = event.dataTransfer.files;
        fileInput.dispatchEvent(new Event('change'));
    });

    uploadForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const files = Array.from(fileInput.files || []);

        try {
            validateFiles(files);
        } catch (error) {
            showAlert('danger', error.message);
            return;
        }

        if (importDataInput.checked && importModeInput.value === 'replace' && files.length > 1) {
            showAlert('danger', 'Bulk live import only supports merge mode. Switch to merge or upload one replace file at a time.');
            return;
        }

        const formData = new FormData(uploadForm);
        const xhr = new XMLHttpRequest();
        const uploadStartedAt = performance.now();
        const totalBytes = files.reduce((total, file) => total + file.size, 0);
        let lastKnownLoaded = 0;

        stopProcessingTimer();
        setUploadingState(true, 'Uploading...');
        setProgressState({
            visible: true,
            value: 0,
            label: '0%',
            stage: 'Uploading files',
            meta: `${files.length} file${files.length === 1 ? '' : 's'} queued for upload`,
            loaded: 0,
            total: totalBytes,
            elapsed: 0,
        });
        xhr.open('POST', uploadForm.action);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) {
                return;
            }

            const now = performance.now();
            const elapsed = (now - uploadStartedAt) / 1000;
            const percentage = Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100));
            const speed = elapsed > 0 ? progressEvent.loaded / elapsed : 0;
            const remainingBytes = Math.max(progressEvent.total - progressEvent.loaded, 0);
            const eta = speed > 0 ? remainingBytes / speed : null;
            lastKnownLoaded = progressEvent.loaded;

            setProgressState({
                visible: true,
                value: percentage,
                label: percentage >= 100 ? '100%' : `${percentage}%`,
                stage: percentage >= 100 ? 'Upload complete. Importing records...' : 'Uploading files',
                meta: percentage >= 100
                    ? 'The file transfer is complete. The server is importing and saving records now.'
                    : `${formatFileSize(progressEvent.loaded)} uploaded from ${formatFileSize(progressEvent.total)}`,
                loaded: progressEvent.loaded,
                total: progressEvent.total,
                speed,
                eta: percentage >= 100 ? 0 : eta,
                elapsed,
                processing: percentage >= 100,
            });
        });

        xhr.upload.addEventListener('load', () => {
            startProcessingTimer(uploadStartedAt, Math.max(lastKnownLoaded, totalBytes));
        });

        xhr.addEventListener('load', () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                const response = JSON.parse(xhr.responseText);
                showAlert('success', response.message);
                showPopup('success', response.message);
                uploadForm.reset();
                resetFileState();

                if (Array.isArray(response.histories) && response.histories.length) {
                    appendHistoryRows(response.histories);
                } else if (response.history) {
                    appendHistoryRow(response.history);
                }

                return;
            }

            let message = 'Upload failed.';

            try {
                const response = JSON.parse(xhr.responseText);
                message = response.error || response.message || message;
            } catch (error) {
                message = xhr.status === 413
                    ? `Upload failed because the web server rejected the request size. Restart Apache/PHP so the new ${uploadMaxMb}MB limit is applied.`
                    : (xhr.statusText || message);
            }

            showAlert('danger', message);
            showPopup('danger', message);
        });

        xhr.addEventListener('error', () => {
            const message = 'Upload failed because the server could not be reached.';
            showAlert('danger', message);
            showPopup('danger', message);
        });

        xhr.addEventListener('loadend', () => {
            stopProcessingTimer();
            setUploadingState(false);
            setProgressState({
                visible: false,
                value: 0,
                label: '0%',
                loaded: 0,
                total: totalBytes,
            });
        });

        xhr.send(formData);
    });
</script>
@endsection
