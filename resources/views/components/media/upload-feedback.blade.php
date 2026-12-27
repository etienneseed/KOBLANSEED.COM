{{-- Upload progress and errors, filled in by public/js/app.js when the form is sent with JavaScript. --}}
<div class="upload-progress d-none mb-3" data-upload-progress>
    <div class="d-flex justify-content-between small mb-1">
        <span>Uploading…</span><span data-upload-percent>0%</span>
    </div>
    <div class="progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
        <div class="progress-bar" style="width: 0%"></div>
    </div>
</div>
<div class="alert alert-danger d-none" role="alert" data-upload-errors></div>
