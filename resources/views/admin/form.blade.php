@extends(config('static-docs.admin_layout') ?: 'static-docs::admin.layout')

@section(config('static-docs.admin_section', 'content'))
    <div class="content">
        <div class="container-fluid">
            <div class="row justify-content-center my-3">
                <div class="col-md-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h4 class="font-weight-bold mb-0 text-dark">
                                <i class="fa fa-file-pen text-primary mr-2"></i>
                                {{ $isEdit ? 'Edit Documentation Page' : 'Create Documentation Page' }}
                            </h4>
                            <a href="{{ route('static-docs.admin.index') }}" class="btn btn-secondary font-weight-bold ms-auto">
                                <i class="fa fa-arrow-left mr-1"></i> Back to Docs Manager
                            </a>
                        </div>

                        <div class="card-body p-4">
                            <form action="{{ $isEdit ? route('static-docs.admin.update', $doc['slug']) : route('static-docs.admin.store') }}"
                                  method="POST">
                                @csrf
                                @if ($isEdit)
                                    @method('PUT')
                                @endif

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="font-weight-bold">Page Title <span class="text-danger">*</span></label>
                                        <input type="text" id="doc_title" name="title" class="form-control @error('title') is-invalid @enderror"
                                               value="{{ old('title', $doc['title']) }}" placeholder="e.g. Advertisements Guide" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="font-weight-bold">URL Slug <span class="text-danger">*</span></label>
                                        <input type="text" id="doc_slug" name="slug" class="form-control @error('slug') is-invalid @enderror"
                                               value="{{ old('slug', $doc['slug']) }}" placeholder="e.g. advertisements" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Sidebar Section <span class="text-danger">*</span></label>
                                        <input type="text" name="section" class="form-control"
                                               value="{{ old('section', $doc['section']) }}" placeholder="CMS Modules" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Show After</label>
                                        <select name="show_after" class="form-control">
                                            <option value="__first__" {{ old('show_after', $showAfter ?? '__first__') === '__first__' ? 'selected' : '' }}>
                                                — Beginning (First) —
                                            </option>
                                            @foreach ($groupedPages ?? [] as $sectionName => $sectionPages)
                                                <optgroup label="{{ $sectionName }}">
                                                    @foreach ($sectionPages as $pageItem)
                                                        <option value="{{ $pageItem['slug'] }}"
                                                            {{ old('show_after', $showAfter ?? '') === $pageItem['slug'] ? 'selected' : '' }}>
                                                            {{ $pageItem['title'] }} (#{{ $pageItem['order'] ?? '' }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Icon</label>
                                        <input type="text" name="icon" class="form-control"
                                               value="{{ old('icon', $doc['icon'] ?? 'fa-book-open') }}" placeholder="fa-book">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                                        <div>
                                            <label class="font-weight-bold mb-0">Markdown Content <span class="text-danger">*</span></label>
                                            <small class="text-muted d-block">Use <code>## Heading</code> / <code>### Subheading</code> for <code>#anchor</code> sub-topics. Paste or drop images directly into the editor.</small>
                                        </div>
                                        <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                            <input type="file" id="doc-image-upload-input" accept="image/*" class="d-none">
                                            <button type="button" id="doc-insert-image-btn" class="btn btn-sm btn-outline-primary font-weight-bold">
                                                <i class="fa fa-image mr-1"></i> Insert Image
                                            </button>
                                            <button type="button" id="doc-insert-video-btn" class="btn btn-sm btn-outline-danger font-weight-bold">
                                                <i class="fa fa-video mr-1"></i> Insert Video
                                            </button>
                                            <span id="doc-image-upload-status" class="small text-muted"></span>
                                        </div>
                                    </div>
                                    <textarea id="doc_content_editor" name="content" rows="16" class="form-control font-monospace @error('content') is-invalid @enderror"
                                              required>{{ old('content', $doc['content']) }}</textarea>
                                </div>

                                <div class="text-right border-top pt-3">
                                    <a href="{{ route('static-docs.admin.index') }}" class="btn btn-secondary mr-2">Cancel</a>
                                    <button type="button" id="doc-preview-btn" class="btn btn-outline-info font-weight-bold mr-2">
                                        <i class="fa fa-eye mr-1"></i> Preview
                                    </button>
                                    <button type="submit" class="btn btn-success font-weight-bold px-4">
                                        <i class="fa fa-save mr-1"></i> {{ $isEdit ? 'Save & Regenerate HTML' : 'Create & Generate HTML' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Live Markdown Preview Modal --}}
    <div class="modal fade" id="doc-preview-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header bg-light" style="color: #334155;">
                    <h5 class="modal-title font-weight-bold" style="color: #334155;">
                        <i class="fa fa-eye mr-2" style="color: #334155;"></i>
                        <span id="doc-preview-title" style="color: #334155;">Documentation Preview</span>
                    </h5>
                    <button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="color: #334155;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div id="doc-preview-body" class="docs-preview-content"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Close Preview</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .docs-preview-content { line-height: 1.75; color: #1e293b; }
        .docs-preview-content h1, .docs-preview-content h2, .docs-preview-content h3 { font-weight: 700; color: #214492; margin-top: 1.25rem; }
        .docs-preview-content h1 { font-size: 1.85rem; border-bottom: 2px solid #E0F3E8; padding-bottom: 0.45rem; margin-top: 0; }
        .docs-preview-content pre { background: #0f172a; color: #e2e8f0; padding: 1rem; border-radius: 10px; overflow-x: auto; }
        .docs-preview-content code { background: #F0F9FA; color: #214492; padding: 0.15rem 0.35rem; border-radius: 6px; }
        .docs-preview-content pre code { background: transparent; color: inherit; padding: 0; }
        .docs-preview-content blockquote { border-left: 4px solid #049304; background: #F0F9FA; padding: 0.75rem 1rem; }
        .docs-preview-content img { max-width: 100%; height: auto; border-radius: 10px; border: 1px solid #dbe7ec; margin: 0.75rem 0; display: block; }
        .docs-preview-content table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        .docs-preview-content table th, .docs-preview-content table td { border: 1px solid #dbe7ec; padding: 0.5rem 0.75rem; }
        .docs-preview-content table th { background: #F0F9FA; color: #214492; }
        .docs-preview-content .docs-video-wrapper { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 12px; margin: 1rem 0; border: 1px solid #dbe7ec; background: #0f172a; }
        .docs-preview-content .docs-video-wrapper iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; }
    </style>

    <script>
        (function () {
            var editor = document.getElementById('doc_content_editor');
            var fileInput = document.getElementById('doc-image-upload-input');
            var insertBtn = document.getElementById('doc-insert-image-btn');
            var statusEl = document.getElementById('doc-image-upload-status');
            var uploadUrl = @json(route('static-docs.admin.uploadImage'));
            var csrfToken = @json(csrf_token());

            function insertAtCursor(text) {
                if (!editor) return;
                var start = editor.selectionStart ?? editor.value.length;
                var end = editor.selectionEnd ?? editor.value.length;
                editor.value = editor.value.slice(0, start) + text + editor.value.slice(end);
                editor.selectionStart = editor.selectionEnd = start + text.length;
                editor.focus();
            }

            async function uploadDocImage(file) {
                if (!file || !file.type.startsWith('image/')) return;
                if (statusEl) statusEl.textContent = 'Uploading image...';
                if (insertBtn) insertBtn.disabled = true;

                var formData = new FormData();
                formData.append('image', file);
                formData.append('_token', csrfToken);

                try {
                    var res = await fetch(uploadUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: formData
                    });
                    if (!res.ok) {
                        var err = await res.json().catch(function () { return {}; });
                        throw new Error(err.message || 'Upload failed');
                    }
                    var data = await res.json();
                    insertAtCursor('\n' + data.markdown + '\n');
                    if (statusEl) statusEl.textContent = 'Image inserted!';
                } catch (e) {
                    if (statusEl) statusEl.textContent = e.message || 'Upload error';
                    alert('Could not upload image: ' + (e.message || 'Unknown error'));
                } finally {
                    if (insertBtn) insertBtn.disabled = false;
                    if (fileInput) fileInput.value = '';
                }
            }

            insertBtn?.addEventListener('click', function () {
                fileInput?.click();
            });

            function extractYouTubeId(url) {
                var match = (url || '').trim().match(/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
                return match ? match[1] : null;
            }

            document.getElementById('doc-insert-video-btn')?.addEventListener('click', function () {
                var url = prompt('Paste a YouTube video URL (e.g. https://www.youtube.com/watch?v=... or https://youtu.be/...):');
                if (!url) return;
                var videoId = extractYouTubeId(url);
                if (!videoId) {
                    alert('Please enter a valid YouTube video URL.');
                    return;
                }
                insertAtCursor('\n[youtube:' + videoId + ']\n');
                if (statusEl) statusEl.textContent = 'YouTube video inserted!';
            });

            fileInput?.addEventListener('change', function () {
                if (fileInput.files && fileInput.files[0]) {
                    uploadDocImage(fileInput.files[0]);
                }
            });

            editor?.addEventListener('paste', function (e) {
                var items = (e.clipboardData || {}).items || [];
                for (var i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image/') === 0) {
                        e.preventDefault();
                        uploadDocImage(items[i].getAsFile());
                        break;
                    }
                }
            });

            editor?.addEventListener('dragover', function (e) {
                e.preventDefault();
            });

            editor?.addEventListener('drop', function (e) {
                var files = (e.dataTransfer || {}).files || [];
                if (files.length && files[0].type.startsWith('image/')) {
                    e.preventDefault();
                    uploadDocImage(files[0]);
                }
            });

            var previewBtn = document.getElementById('doc-preview-btn');
            var previewModal = document.getElementById('doc-preview-modal');
            var previewBody = document.getElementById('doc-preview-body');
            var previewTitle = document.getElementById('doc-preview-title');
            var previewUrl = @json(route('static-docs.admin.preview'));

            function openPreviewModal() {
                if (window.jQuery && typeof window.jQuery(previewModal).modal === 'function') {
                    window.jQuery(previewModal).modal('show');
                } else if (window.bootstrap && window.bootstrap.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(previewModal).show();
                }
            }

            previewBtn?.addEventListener('click', async function () {
                var titleVal = document.getElementById('doc_title')?.value?.trim();
                if (previewTitle) previewTitle.textContent = titleVal ? ('Preview: ' + titleVal) : 'Documentation Preview';
                if (previewBody) previewBody.innerHTML = '<div class="text-center text-muted py-4"><i class="fa fa-spinner fa-spin mr-2"></i>Rendering preview...</div>';
                openPreviewModal();

                try {
                    var res = await fetch(previewUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ content: editor ? editor.value : '' })
                    });
                    var data = await res.json();
                    if (previewBody) {
                        previewBody.innerHTML = data.html || '<p class="text-muted">Nothing to preview.</p>';
                    }
                } catch (e) {
                    if (previewBody) {
                        previewBody.innerHTML = '<div class="alert alert-danger">Could not render preview.</div>';
                    }
                }
            });
        })();
    </script>

    @if (!$isEdit)
        <script>
            document.getElementById('doc_title')?.addEventListener('input', function () {
                var slugInput = document.getElementById('doc_slug');
                if (slugInput && !slugInput.dataset.touched) {
                    slugInput.value = this.value.toLowerCase().trim()
                        .replace(/[^a-z0-9\s-]/g, '')
                        .replace(/\s+/g, '-')
                        .replace(/-+/g, '-');
                }
            });
            document.getElementById('doc_slug')?.addEventListener('input', function () {
                this.dataset.touched = '1';
            });
        </script>
    @endif
@endsection
