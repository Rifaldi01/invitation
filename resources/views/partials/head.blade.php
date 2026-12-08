<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="theme-color" content="#183B32" />
<meta name="application-name" content="Satyainvite" />

<title>
    {{ filled($title ?? null) ? $title.' — Satyainvite' : 'Satyainvite — Premium Digital Invitation' }}
</title>

<link rel="icon" href="/satyainvite.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/satyainvite.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
