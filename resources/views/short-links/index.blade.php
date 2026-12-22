<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendekin — URL Shortener UMKM</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f4f6fb;
            color: #1e293b;
            line-height: 1.5;
        }
        .container { max-width: 1024px; margin: 0 auto; padding: 28px 16px 48px; }
        .header { text-align: center; margin-bottom: 24px; }
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            background: #dbeafe; color: #1d4ed8; font-size: 12px; font-weight: 700; letter-spacing: 0.06em;
        }
        h1 { margin: 8px 0 4px; font-size: 30px; }
        .subtitle { margin: 0; color: #64748b; font-size: 14px; }
        .card {
            background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
            padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .card h2 { margin: 0 0 14px; font-size: 18px; }
        .field { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        input[type="url"], input[type="text"], input[type="datetime-local"] {
            width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px;
            font-size: 14px; background: #fff;
        }
        input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }
        .hint { font-size: 12px; color: #64748b; margin-top: 4px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        @media (max-width: 640px) { .grid-2 { grid-template-columns: 1fr; } }
        .btn {
            display: inline-block; padding: 10px 16px; border: 0; border-radius: 8px;
            font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        .btn-primary { width: 100%; background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-warn { background: #fef3c7; color: #92400e; padding: 6px 10px; font-size: 12px; }
        .btn-danger { background: #fee2e2; color: #991b1b; padding: 6px 10px; font-size: 12px; }
        .alert {
            padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;
        }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert-error ul { margin: 6px 0 0; padding-left: 18px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-weight: 600; color: #475569; white-space: nowrap; }
        .code-pill {
            display: inline-block; padding: 2px 8px; border-radius: 6px;
            background: #f1f5f9; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px;
        }
        .status-pill {
            display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 12px; font-weight: 600;
        }
        .status-active { background: #dcfce7; color: #166534; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        .status-expired { background: #ffedd5; color: #9a3412; }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; }
        .url-cell { max-width: 240px; word-break: break-all; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <span class="badge">K01 · PENDEKIN</span>
        <h1>Pendekin</h1>
        <p class="subtitle">Pemendek URL katalog UMKM dengan Redis caching &amp; statistik klik harian.</p>
    </div>

    <div class="card">
        <h2>Buat Short Link Baru</h2>

        @if (session('created_link'))
            <div class="alert alert-success">
                <strong>Short link berhasil dibuat:</strong>
                <a href="{{ session('created_link.short_url') }}" target="_blank" rel="noopener">
                    {{ session('created_link.short_url') }}
                </a>
                <div class="hint">Tujuan: {{ session('created_link.original_url') }}</div>
            </div>
        @endif

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Validasi gagal:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('short-links.store') }}" method="POST">
            @csrf
            <div class="field">
                <label for="original_url">URL Panjang</label>
                <input type="url" id="original_url" name="original_url" value="{{ old('original_url') }}"
                       placeholder="https://contoh-umkm.com/katalog-produk" required>
                <div class="hint">Wajib menggunakan protokol http:// atau https://.</div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="custom_alias">Custom Alias (Opsional)</label>
                    <input type="text" id="custom_alias" name="custom_alias" value="{{ old('custom_alias') }}"
                           placeholder="promo-lebaran-2027">
                    <div class="hint">Kosongkan untuk kode acak 6 karakter. Hanya huruf, angka, dan tanda hubung (-).</div>
                </div>
                <div class="field">
                    <label for="expires_at">Kedaluwarsa (Opsional)</label>
                    <input type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at') }}">
                    <div class="hint">Kosongkan jika link aktif tanpa batas waktu.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Pendekin URL</button>
        </form>
    </div>

    <div class="card">
        <h2>Daftar Short Link</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Short URL</th>
                        <th>URL Asli</th>
                        <th>Status</th>
                        <th>Kedaluwarsa</th>
                        <th>Total Klik</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($shortLinks as $link)
                    <tr>
                        <td><span class="code-pill">{{ $link->code }}</span></td>
                        <td><a href="{{ url('/' . $link->code) }}" target="_blank" rel="noopener">{{ url('/' . $link->code) }}</a></td>
                        <td class="url-cell">{{ $link->original_url }}</td>
                        <td>
                            @if (! $link->is_active)
                                <span class="status-pill status-inactive">Nonaktif</span>
                            @elseif ($link->isExpired())
                                <span class="status-pill status-expired">Kedaluwarsa</span>
                            @else
                                <span class="status-pill status-active">Aktif</span>
                            @endif
                        </td>
                        <td>{{ $link->expires_at ? $link->expires_at->format('Y-m-d H:i') : 'Tidak ada' }}</td>
                        <td><strong>{{ $link->clicks_count }}</strong></td>
                        <td>
                            <div class="actions">
                                @if ($link->is_active)
                                    <form action="{{ route('short-links.deactivate', $link) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-warn">Nonaktifkan</button>
                                    </form>
                                @endif
                                <form action="{{ route('short-links.destroy', $link) }}" method="POST"
                                      onsubmit="return confirm('Hapus short link /{{ $link->code }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">Belum ada short link.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Statistik Jumlah Klik per Hari</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Total Klik</th>
                        <th>Rincian per Kode</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($dailyStats as $day)
                    <tr>
                        <td><span class="code-pill">{{ $day['date'] }}</span></td>
                        <td><strong>{{ $day['total'] }}</strong></td>
                        <td>
                            @foreach ($day['per_link'] as $code => $count)
                                <span class="code-pill">/{{ $code }}: {{ $count }}</span>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="muted">Belum ada klik tercatat.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>