<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <p>Bonjour,</p>

    <p>
        @if ($customMessage)
            {!! nl2br(e($customMessage)) !!}
        @else
            Dans le cadre de notre procédure de circularisation des comptes fournisseurs,
            nous vous invitons à nous indiquer le solde de votre compte auprès de
            {{ count($entityNames) > 1 ? 'nos entités' : 'notre entité' }}
            <strong>{{ implode(', ', $entityNames) }}</strong>, tel qu'il apparaît dans
            votre propre comptabilité, via ce lien sécurisé :
        @endif
        <a href="{{ $portalUrl }}" style="color: #7c3aed;">Déclarer votre solde</a>
    </p>

    <p>
        Fournisseur concerné : <strong>{{ $supplierName }}</strong><br>
        Date limite de réponse : <strong>{{ $formattedDueDate }}</strong>
    </p>

    <p>Nous vous remercions par avance pour votre collaboration.</p>

    <p>Cordialement,<br>Le Service Comptable</p>
</body>
</html>
