<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class OpenGraphController extends Controller
{
    /**
     * Serve dynamic Open Graph metadata for a Kos detail URL (/kos/{id}).
     */
    public function kos(Request $request, int $id): Response
    {
        $kos = Kos::with('fasilitas:id,nama')->find($id);

        $baseUrl = rtrim($request->getSchemeAndHttpHost() ?: (string) config('app.url', 'https://kostara.web.id'), '/');
        if (str_starts_with((string) config('app.url'), 'https://') && str_starts_with($baseUrl, 'http://')) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($appHost && $request->getHost() === $appHost) {
                $baseUrl = preg_replace('#^http://#i', 'https://', $baseUrl) ?? $baseUrl;
            }
        }

        $canonicalUrl = "{$baseUrl}/kos/{$id}";
        $meta = $kos
            ? $this->buildKosMeta($kos, $baseUrl, $canonicalUrl)
            : $this->buildDefaultMeta($baseUrl, $canonicalUrl);

        $spaIndexPath = public_path('index.html');
        if (is_file($spaIndexPath) && is_readable($spaIndexPath)) {
            $html = (string) file_get_contents($spaIndexPath);
            $injectedHtml = $this->injectMetaIntoSpaHtml($html, $meta);

            return response($injectedHtml, $kos ? 200 : 404, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'public, max-age=120',
            ]);
        }

        return response()
            ->view('og.kos', [
                'meta' => $meta,
                'kos' => $kos,
            ], $kos ? 200 : 404)
            ->header('Cache-Control', 'public, max-age=120');
    }

    /**
     * Build Open Graph metadata payload for a specific Kos property.
     *
     * @return array{title: string, description: string, image: string, image_alt: string, url: string}
     */
    private function buildKosMeta(Kos $kos, string $baseUrl, string $canonicalUrl): array
    {
        $harga = 'Rp '.number_format((int) $kos->harga, 0, ',', '.');
        $jenisLabel = match ($kos->jenis) {
            'putra' => 'Kos Putra',
            'putri' => 'Kos Putri',
            'campur' => 'Kos Campur',
            default => 'Kos',
        };

        $title = "{$kos->nama} - {$harga}/bln | Kostara";

        $parts = [
            $jenisLabel,
            trim((string) $kos->alamat),
        ];

        $facilityNames = $kos->fasilitas->pluck('nama')->take(3)->implode(', ');
        if ($facilityNames !== '') {
            $parts[] = "Fasilitas: {$facilityNames}";
        }

        $description = Str::limit(implode(' • ', array_filter($parts)), 220);
        $image = $this->resolveKosImageUrl(is_array($kos->foto) ? $kos->foto : [], $baseUrl);

        return [
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'image_alt' => "Foto {$kos->nama} - {$jenisLabel}",
            'url' => $canonicalUrl,
        ];
    }

    /**
     * Build fallback Open Graph metadata payload when a Kos record is unavailable.
     *
     * @return array{title: string, description: string, image: string, image_alt: string, url: string}
     */
    private function buildDefaultMeta(string $baseUrl, string $canonicalUrl): array
    {
        return [
            'title' => 'Kostara - Platform Pencarian & Sewa Kos Terintegrasi',
            'description' => 'Temukan kos terbaik sesuai kebutuhanmu di seluruh Indonesia. Lokasi strategis, fasilitas lengkap, dan harga transparan langsung dari pemilik.',
            'image' => "{$baseUrl}/logo.png",
            'image_alt' => 'Logo Kostara Indonesia',
            'url' => $canonicalUrl,
        ];
    }

    /**
     * Resolve absolute HTTPS image URL for WhatsApp and social crawlers.
     *
     * @param  array<int, mixed>  $fotoList
     */
    private function resolveKosImageUrl(array $fotoList, string $baseUrl): string
    {
        $first = $fotoList[0] ?? null;

        if (! is_string($first) || trim($first) === '') {
            return "{$baseUrl}/logo.png";
        }

        $trimmed = trim($first);

        if (str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, 'http://')) {
            if (str_starts_with($baseUrl, 'https://')) {
                $baseHost = parse_url($baseUrl, PHP_URL_HOST);
                $imgHost = parse_url($trimmed, PHP_URL_HOST);
                if ($baseHost && $imgHost && $baseHost === $imgHost) {
                    return preg_replace('#^http://#i', 'https://', $trimmed) ?? $trimmed;
                }
            }

            return $trimmed;
        }

        $normalizedPath = str_starts_with($trimmed, '/') ? $trimmed : "/{$trimmed}";

        return "{$baseUrl}{$normalizedPath}";
    }

    /**
     * Replace default Open Graph tags inside built SPA index.html with property-specific tags.
     *
     * @param  array{title: string, description: string, image: string, image_alt: string, url: string}  $meta
     */
    private function injectMetaIntoSpaHtml(string $html, array $meta): string
    {
        $esc = static fn (string $value): string => e($value);

        $ogBlock = implode("\n", [
            '<!-- OG_META_START -->',
            '    <meta property="og:site_name" content="Kostara" />',
            '    <meta property="og:locale" content="id_ID" />',
            '    <meta property="og:type" content="website" />',
            '    <meta property="og:title" content="'.$esc($meta['title']).'" />',
            '    <meta property="og:description" content="'.$esc($meta['description']).'" />',
            '    <meta property="og:url" content="'.$esc($meta['url']).'" />',
            '    <meta property="og:image" content="'.$esc($meta['image']).'" />',
            '    <meta property="og:image:alt" content="'.$esc($meta['image_alt']).'" />',
            '    <meta name="twitter:card" content="summary_large_image" />',
            '    <meta name="twitter:title" content="'.$esc($meta['title']).'" />',
            '    <meta name="twitter:description" content="'.$esc($meta['description']).'" />',
            '    <meta name="twitter:image" content="'.$esc($meta['image']).'" />',
            '    <!-- OG_META_END -->',
        ]);

        $updated = preg_replace('/<title>.*?<\/title>/is', '<title>'.$esc($meta['title']).'</title>', $html, 1) ?? $html;
        $updated = preg_replace('/<meta\s+name="description"\s+content="[^"]*"\s*\/?>/i', '<meta name="description" content="'.$esc($meta['description']).'" />', $updated, 1) ?? $updated;

        if (str_contains($updated, '<!-- OG_META_START -->') && str_contains($updated, '<!-- OG_META_END -->')) {
            $updated = preg_replace('/<!--\s*OG_META_START\s*-->.*?<!--\s*OG_META_END\s*-->/is', $ogBlock, $updated, 1) ?? $updated;
        } else {
            $updated = str_replace('</head>', "    {$ogBlock}\n  </head>", $updated);
        }

        return $updated;
    }
}
