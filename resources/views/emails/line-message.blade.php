<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <p>{!! nl2br(e($body)) !!}</p>

    <p>
        Pour répondre à ce mail, veuillez cliquer sur le bouton suivant :
        <a href="{{ $conversationUrl }}" style="color: #7c3aed;">Répondre</a>
    </p>

    <p>
        Fournisseur concerné : <strong>{{ $supplierName }}</strong>
    </p>

    <p>Cordialement,<br>Le Service Comptable</p>
</body>
</html>
