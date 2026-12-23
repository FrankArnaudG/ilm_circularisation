<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5;">
    <p>Bonjour,</p>

    <p>{!! nl2br(e($body)) !!}</p>

    <p>
        <a href="{{ $conversationUrl }}" style="color: #7c3aed;">Répondre à ce message</a>
    </p>

    <p>
        Fournisseur concerné : <strong>{{ $supplierName }}</strong>
    </p>

    <p>Cordialement,<br>Le Service Comptable</p>
</body>
</html>
