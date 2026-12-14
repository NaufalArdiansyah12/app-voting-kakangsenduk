<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font: 11pt 'DejaVu Sans', sans-serif; color: #171717; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 1.5rem; }
        th, td { border: 1px solid #d4d4d4; padding: 0.35rem; text-align: left; }
        th { background-color: #f5f5f5; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>{{ $report['periode']['nama_periode'] }} · {{ ucfirst($report['status_hasil']) }}</p>
    <p>Dicetak {{ $report['diperbarui_pada'] }}</p>
    @foreach ($report['kategori'] as $category => $result)
        <h2>{{ $category }}</h2>
        <table>
            <thead><tr><th>Peringkat</th><th>Nomor</th><th>Nama</th><th>Suara</th><th>Persentase</th></tr></thead>
            <tbody>
                @foreach ($result['peringkat'] as $row)
                    <tr>
                        <td>{{ $row['peringkat'] }}</td><td>{{ $row['nomor_peserta'] }}</td><td>{{ $row['nama'] }}</td>
                        <td>{{ $row['jumlah_suara'] }}</td><td>{{ $row['persentase'] }}%</td>
                    </tr>
                @endforeach
                <tr><th colspan="3">Total kategori</th><td colspan="2">{{ $result['total_suara'] }}</td></tr>
            </tbody>
        </table>
    @endforeach
    <p>Total suara {{ $report['total_suara'] }}</p>
</body>
</html>
