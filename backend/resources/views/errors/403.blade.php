<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Access denied</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main class="guest"><div class="card"><h1>Access denied</h1><p>{{ $exception->getMessage() ?: 'You do not have permission to see this or do that.' }}</p><a class="btn" href="{{ url('/dashboard') }}">Back to dashboard</a></div></main></body>
</html>
