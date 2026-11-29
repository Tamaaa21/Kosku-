<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $meta['title'] }}</title>
    <meta name="description" content="{{ $meta['description'] }}" />
    <link rel="canonical" href="{{ $meta['url'] }}" />

    <!-- Open Graph / WhatsApp Preview -->
    <meta property="og:site_name" content="Kostara" />
    <meta property="og:locale" content="id_ID" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="{{ $meta['title'] }}" />
    <meta property="og:description" content="{{ $meta['description'] }}" />
    <meta property="og:url" content="{{ $meta['url'] }}" />
    <meta property="og:image" content="{{ $meta['image'] }}" />
    <meta property="og:image:alt" content="{{ $meta['image_alt'] }}" />

    <!-- Twitter Card Fallback -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $meta['title'] }}" />
    <meta name="twitter:description" content="{{ $meta['description'] }}" />
    <meta name="twitter:image" content="{{ $meta['image'] }}" />
</head>
<body style="font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <main style="max-width: 560px; margin: 40px auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
        <img src="{{ $meta['image'] }}" alt="{{ $meta['image_alt'] }}" style="width: 100%; max-height: 300px; object-fit: cover; display: block;" />
        <div style="padding: 20px;">
            <p style="margin: 0 0 6px; font-size: 12px; font-weight: 700; color: #017E91; text-transform: uppercase; letter-spacing: 0.05em;">Kostara Indonesia</p>
            <h1 style="margin: 0 0 8px; font-size: 20px; line-height: 1.3;">{{ $meta['title'] }}</h1>
            <p style="margin: 0 0 16px; font-size: 14px; color: #475569; line-height: 1.5;">{{ $meta['description'] }}</p>
            <a href="{{ $meta['url'] }}" style="display: inline-block; padding: 10px 16px; background: #017E91; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 14px; border-radius: 10px;">
                Lihat Detail Kos
            </a>
        </div>
    </main>
</body>
</html>
