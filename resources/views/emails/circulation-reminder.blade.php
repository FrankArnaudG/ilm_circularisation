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
            Sauf erreur de notre part, nous n'avons pas encore reçu votre déclaration de solde
            concernant {{ count($entityNames) > 1 ? 'nos entités' : 'notre entité' }}
            <strong>{{ implode(', ', $entityNames) }}</strong> au titre de notre clôture comptable.
            <br><br>
            Merci de bien vouloir nous transmettre votre solde ainsi que votre relevé de compte dans
            les meilleurs délais, via ce lien sécurisé :
        @endif
        <a href="{{ $portalUrl }}" style="color: #7c3aed;">Déclarer votre solde</a>
    </p>

    <p>
        Fournisseur concerné : <strong>{{ $supplierName }}</strong>
    </p>

    <p>
        Si vous avez déjà répondu entre-temps, merci de ne pas tenir compte de ce message.
    </p>

    <p>Cordialement,<br>Le Service Comptable</p>
</body>
</html>
