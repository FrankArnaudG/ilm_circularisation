<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <p>Bonjour,</p>

    <p>
        Le fournisseur <strong>{{ $supplierName }}</strong> vient de déclarer son solde
        dans le cadre de notre procédure de circularisation des comptes fournisseurs.
    </p>

    <p>
        <a href="{{ $campaignUrl }}">Ouvrir la campagne concernée</a>
    </p>

    <p style="font-size: 13px; color: #6b7280;">
        Ce lien ouvre le tableau de bord interne : une connexion est nécessaire pour y accéder.
    </p>

    <p>Cordialement.</p>
</body>
</html>
