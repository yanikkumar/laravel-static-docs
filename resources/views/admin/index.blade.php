@extends(config('static-docs.admin_layout') ?: 'static-docs::admin.layout')

@section(config('static-docs.admin_section', 'content'))
    <div class="content">
        <div class="container-fluid">
            <div class="row my-3">
                <div class="col-md-12">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="font-weight-bold mb-0 text-dark">
                                    <i class="fa fa-book text-primary mr-2"></i> Static Documentation Manager
                                </h4>
                                <small class="text-muted">Database-free Markdown - Static HTML generator.</small>
                            </div>
                            <div class="d-inline-flex align-items-center ms-auto" style="gap: 8px;">
                                <form id="bulk-delete-docs-form" action="{{ route('static-docs.admin.bulkDestroy') }}" method="POST"
                                      class="d-inline m-0"
                                      onsubmit="return confirm('Delete all selected documentation pages?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" id="bulk-delete-docs-btn" class="btn btn-danger font-weight-bold d-none">
                                        <i class="fa fa-trash mr-1"></i> Delete Selected (<span id="bulk-delete-count">0</span>)
                                    </button>
                                </form>
                                <a href="{{ route('static-docs.index') }}" target="_blank" class="btn btn-outline-info font-weight-bold">
                                    <i class="fa fa-external-link-alt mr-1"></i> View Docs
                                </a>
                                <form action="{{ route('static-docs.admin.rebuild') }}" method="POST" class="d-inline m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary font-weight-bold">
                                        <i class="fa fa-hammer mr-1"></i> Rebuild All HTML
                                    </button>
                                </form>
                                <a href="{{ route('static-docs.admin.create') }}" class="btn btn-success font-weight-bold">
                                    <i class="fa fa-plus-circle mr-1"></i> Add Doc Page
                                </a>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 36px;" class="text-center">
                                                <input type="checkbox" id="select-all-docs" title="Select all">
                                            </th>
                                            <th style="width: 60px;">Order</th>
                                            <th>Sidebar Section</th>
                                            <th>Title</th>
                                            <th>Slug / Dynamic Route</th>
                                            <th>Updated</th>
                                            <th style="width: 140px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($docs as $doc)
                                            <tr>
                                                <td class="text-center">
                                                    <input type="checkbox" class="doc-row-checkbox" value="{{ $doc['slug'] }}">
                                                </td>
                                                <td class="text-center font-weight-bold">{{ $doc['order'] ?? 10 }}</td>
                                                <td><span class="badge badge-secondary">{{ $doc['section'] ?? 'General' }}</span></td>
                                                <td class="font-weight-bold text-primary">
                                                    <i class="fa {{ $doc['icon'] ?? 'fa-file-lines' }} mr-1"></i> {{ $doc['title'] }}
                                                </td>
                                                <td>
                                                    <a href="{{ route('static-docs.show', $doc['slug']) }}" target="_blank" class="text-decoration-none">
                                                        <code>/{{ trim(config('static-docs.route_prefix', 'docs'), '/') }}/{{ $doc['slug'] }}</code>
                                                    </a>
                                                </td>
                                                <td>
                                                    <small class="text-muted" title="{{ $doc['updated_at'] ?? '' }}">
                                                        {{ !empty($doc['updated_at']) ? \Carbon\Carbon::parse($doc['updated_at'])->diffForHumans() : '-' }}
                                                    </small>
                                                </td>
                                                <td class="text-center text-nowrap">
                                                    <div class="d-inline-flex align-items-center" style="gap: 4px;">
                                                        <a href="{{ route('static-docs.show', $doc['slug']) }}" target="_blank"
                                                           class="btn btn-xs btn-outline-primary px-2 py-1" title="View Static HTML">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <a href="{{ route('static-docs.admin.edit', $doc['slug']) }}"
                                                           class="btn btn-xs btn-info px-2 py-1" title="Edit">
                                                            <i class="fa fa-pencil-alt"></i>
                                                        </a>
                                                        <form action="{{ route('static-docs.admin.destroy', $doc['slug']) }}" method="POST"
                                                              class="d-inline m-0"
                                                              onsubmit="return confirm('Delete this doc page and its static HTML?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-xs btn-danger px-2 py-1" title="Delete">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4">
                                                    No documentation pages yet. Click <strong>Add Doc Page</strong> to generate your first static doc.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @if (($pagination['total'] ?? 0) > 0)
                            <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2 px-3">
                                <small class="text-muted">
                                    Total pages: <strong>{{ $pagination['total'] }}</strong>
                                </small>
                                <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                    @if (!empty($pagination['prev_cursor']))
                                        <a href="{{ route('static-docs.admin.index', ['cursor' => $pagination['prev_cursor'], 'per_page' => $pagination['per_page']]) }}"
                                           class="btn btn-sm btn-outline-secondary">
                                            <i class="fa fa-chevron-left mr-1"></i> Previous
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                                            <i class="fa fa-chevron-left mr-1"></i> Previous
                                        </button>
                                    @endif

                                    @if (!empty($pagination['next_cursor']))
                                        <a href="{{ route('static-docs.admin.index', ['cursor' => $pagination['next_cursor'], 'per_page' => $pagination['per_page']]) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Next <i class="fa fa-chevron-right ml-1"></i>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-primary" disabled>
                                            Next <i class="fa fa-chevron-right ml-1"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Theme & Logo Customizer --}}
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="font-weight-bold mb-0 text-dark">
                                <i class="fa fa-palette text-primary mr-2"></i> Docs Theme &amp; Project Logo
                            </h5>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('static-docs.admin.theme') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="font-weight-bold">Theme Preset</label>
                                        <select name="preset" class="form-control">
                                            @foreach ($presets as $key => $preset)
                                                <option value="{{ $key }}" {{ ($theme['preset'] ?? '') === $key ? 'selected' : '' }}>
                                                    {{ $preset['label'] ?? ucfirst($key) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="font-weight-bold">Brand Title</label>
                                        <input type="text" name="brand_title" class="form-control"
                                               value="{{ $theme['brand_title'] ?? 'Project Documentation' }}" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="font-weight-bold">Project Logo URL / Asset Path</label>
                                        <input type="text" name="logo_url" class="form-control"
                                               value="{{ $theme['logo_url'] ?? '' }}" placeholder="e.g. assets/img/logo.png">
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Or Upload Logo</label>
                                        <input type="file" name="logo_file" class="form-control" accept="image/*">
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Primary Color</label>
                                        <input type="color" name="primary_color" class="form-control"
                                               value="{{ $theme['primary_color'] ?? '#214492' }}">
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Secondary Accent</label>
                                        <input type="color" name="secondary_color" class="form-control"
                                               value="{{ $theme['secondary_color'] ?? '#049304' }}">
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="font-weight-bold">Sidebar Background</label>
                                        <input type="color" name="sidebar_bg" class="form-control"
                                               value="{{ $theme['sidebar_bg'] ?? '#F0F9FA' }}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold">Custom CSS (Optional)</label>
                                        <textarea name="custom_css" rows="2" class="form-control font-monospace"
                                                  placeholder=".docs-content h1 { color: #214492; }">{{ $theme['custom_css'] ?? '' }}</textarea>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <button type="submit" class="btn btn-primary font-weight-bold">
                                        <i class="fa fa-save mr-1"></i> Save Theme &amp; Rebuild HTML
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
            var selectAll = document.getElementById('select-all-docs');
            var bulkForm = document.getElementById('bulk-delete-docs-form');
            var bulkBtn = document.getElementById('bulk-delete-docs-btn');
            var countSpan = document.getElementById('bulk-delete-count');

            function syncBulkState() {
                var checked = document.querySelectorAll('.doc-row-checkbox:checked');
                if (countSpan) countSpan.textContent = checked.length;
                if (bulkBtn) bulkBtn.classList.toggle('d-none', checked.length === 0);
            }

            selectAll?.addEventListener('change', function () {
                document.querySelectorAll('.doc-row-checkbox').forEach(function (cb) {
                    cb.checked = selectAll.checked;
                });
                syncBulkState();
            });

            document.querySelectorAll('.doc-row-checkbox').forEach(function (cb) {
                cb.addEventListener('change', syncBulkState);
            });

            bulkForm?.addEventListener('submit', function () {
                bulkForm.querySelectorAll('input[name="slugs[]"]').forEach(function (el) { el.remove(); });
                document.querySelectorAll('.doc-row-checkbox:checked').forEach(function (cb) {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'slugs[]';
                    hidden.value = cb.value;
                    bulkForm.appendChild(hidden);
                });
            });
        })();
    </script>
@endsection
