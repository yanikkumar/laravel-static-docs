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
                                            <span id="doc-image-upload-status" class="small text-muted"></span>
                                        </div>
                                    </div>
                                    <textarea id="doc_content_editor" name="content" rows="16" class="form-control font-monospace @error('content') is-invalid @enderror"
                                              required>{{ old('content', $doc['content']) }}</textarea>
                                </div>

                                <div class="text-right border-top pt-3">
                                    <a href="{{ route('static-docs.admin.index') }}" class="btn btn-secondary mr-2">Cancel</a>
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
