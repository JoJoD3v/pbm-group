<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Report Pacchetti — {{ now()->format('d/m/Y') }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #2b2b2b; margin: 0; padding: 20px; }
        .company-name { font-size: 16px; font-weight: bold; color: #1f4e79; }
        .header { border-bottom: 2px solid #1f4e79; padding-bottom: 10px; margin-bottom: 16px; }
        .title { text-align: center; font-size: 15px; font-weight: bold; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #1f4e79; color: #fff; }
        .tot td { font-weight: bold; background: #eef3f8; }
        .footer { margin-top: 20px; font-size: 9px; color: #777; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">PBM GROUP</div>
    </div>

    <div class="title">Report Pacchetti Viaggi</div>

    <table>
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Pacchetto</th>
                <th>Tipo Lavoro</th>
                <th>Data Acquisto</th>
                <th>Acquistati</th>
                <th>Utilizzati</th>
                <th>Residui</th>
                <th>Prezzo</th>
            </tr>
        </thead>
        <tbody>
            @foreach($acquisti as $acquisto)
                <tr>
                    <td>{{ $acquisto->customer->display_name }}</td>
                    <td>{{ $acquisto->pacchetto->nome }}</td>
                    <td>{{ $acquisto->pacchetto->categoria_label }}</td>
                    <td>{{ $acquisto->data_acquisto->format('d/m/Y') }}</td>
                    <td>{{ $acquisto->viaggi_acquistati }}</td>
                    <td>{{ $acquisto->utilizzati }}</td>
                    <td>{{ $acquisto->residuo }}</td>
                    <td>€ {{ number_format($acquisto->prezzo_pagato, 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td colspan="4">Totale</td>
                <td>{{ $totali['acquistati'] }}</td>
                <td>{{ $totali['utilizzati'] }}</td>
                <td>{{ $totali['residui'] }}</td>
                <td>€ {{ number_format($totali['incasso'], 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        PBM Group — Report generato automaticamente il {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
