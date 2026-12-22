<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <p>Bonjour,</p>

    <p>
        Pour information, une demande de confirmation de solde a été envoyée à
        <strong>{{ $primaryEmail }}</strong> dans le cadre de notre procédure de
        circularisation des comptes fournisseurs, concernant le fournisseur
        <strong>{{ $supplierName }}</strong>
        ({{ count($entityNames) > 1 ? 'entités' : 'entité' }} {{ implode(', ', $entityNames) }}).
    </p>

    @if ($customMessage)
        <p>{!! nl2br(e($customMessage)) !!}</p>
    @endif

    <p>
        Réponse attendue avant le <strong>{{ $formattedDueDate }}</strong>.
    </p>

    <p>
        Ceci est une copie d'information : le lien de déclaration, strictement
        personnel, n'est transmis qu'au destinataire principal ci-dessus.
    </p>

    <p>Cordialement.</p>
</body>
</html>
