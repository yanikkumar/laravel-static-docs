<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $theme['brand_title'] ?? 'Project Documentation' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css">
</head>
<body style="background-color: #F0F9FA;" class="min-vh-100 d-flex align-items-center justify-content-center">
    <div class="container py-4">
        <div class="card shadow-sm border-0 mx-auto" style="max-width: 620px; border-radius: 14px;">
            <div class="card-body p-5 text-center">
                <i class="fa fa-book-open fa-3x mb-3" style="color: #214492;"></i>
                @if (!empty($missingSlug))
                    <h4 class="fw-bold">Documentation Not Found</h4>
                    <p class="text-muted">No documentation page has been generated for <code>{{ $missingSlug }}</code> yet.</p>
                @else
                    <h4 class="fw-bold">{{ $theme['brand_title'] ?? 'Project Documentation' }}</h4>
                    <p class="text-muted">No documentation pages have been created yet.</p>
                @endif
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <a href="{{ url(config('static-docs.back_url', '/')) }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-left me-1"></i> {{ config('static-docs.back_label', 'Back to App') }}
                    </a>
                    @php
                        $canManage = auth()->check() && (!method_exists(auth()->user(), 'isSuperAdmin') || auth()->user()->isSuperAdmin());
                    @endphp
                    @if ($canManage)
                        <a href="{{ route('static-docs.admin.create', ['slug' => $missingSlug ?? '']) }}" class="btn btn-primary" style="background-color: #214492; border-color: #214492;">
                            <i class="fa fa-plus-circle me-1"></i> Create This Doc
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</body>
</html>
