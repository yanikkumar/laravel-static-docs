<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Docs Manager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-light bg-white border-bottom px-4 py-2 mb-3">
        <a class="navbar-brand fw-bold" href="{{ route('static-docs.admin.index') }}">
            <i class="fa fa-book text-primary me-2"></i>Static Docs Manager
        </a>
        <a href="{{ url(config('static-docs.back_url', '/')) }}" class="btn btn-sm btn-outline-secondary">
            {{ config('static-docs.back_label', 'Back to App') }}
        </a>
    </nav>
    @yield(config('static-docs.admin_section', 'content'))
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
