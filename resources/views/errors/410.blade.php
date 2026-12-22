<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>410 — Link Tidak Tersedia | Pendekin</title>
    <style>
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f4f6fb; color: #1e293b; padding: 16px;
        }
        .box {
            max-width: 440px; width: 100%; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 12px; padding: 28px; text-align: center;
        }
        .code { font-size: 44px; font-weight: 800; color: #dc2626; margin: 0; }
        h1 { font-size: 20px; margin: 8px 0 6px; }
        p { color: #64748b; font-size: 14px; margin: 0 0 18px; }
        a {
            display: inline-block; background: #2563eb; color: #fff; text-decoration: none;
            padding: 10px 16px; border-radius: 8px; font-size: 14px; font-weight: 600;
        }
    </style>
</head>
<body>
<div class="box">
    <p class="code">410</p>
    <h1>Short Link Tidak Tersedia</h1>
    <p>{{ $exception->getMessage() ?: 'Link ini sudah dinonaktifkan atau melewati tanggal kedaluwarsa.' }}</p>
    <a href="{{ url('/') }}">Kembali ke Pendekin</a>
</div>
</body>
</html>