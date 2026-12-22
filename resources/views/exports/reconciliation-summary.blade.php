<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        h2 { font-size: 13px; margin-top: 18px; margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; }
        th { background-color: #f3f4f6; }
        .meta td:first-child { font-weight: bold; width: 160px; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h1>Synthèse du rapprochement des soldes fournisseurs</h1>

    <h2>Détail par fournisseur et entité</h2>
    <table>
        <thead>
            <tr>
                <th>Fournisseur</th>
                <th>Entité</th>
                <th>Du</th>
                <th>Au</th>
                <th class="text-right">Solde comptable</th>
                <th class="text-right">Solde FRS</th>
                <th class="text-right">Écart</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['supplier'] }}</td>
                    <td>{{ $row['entity'] }}</td>
                    <td>{{ $row['period_start'] }}</td>
                    <td>{{ $row['period_end'] }}</td>
                    <td class="text-right">{{ $row['book_balance'] }}</td>
                    <td class="text-right">{{ $row['declared_balance'] }}</td>
                    <td class="text-right">{{ $row['gap'] }}</td>
                    <td>{{ $row['status'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
