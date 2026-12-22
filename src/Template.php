<?php
declare(strict_types=1);

namespace Tawtheeq;

/** Validates and renders uploaded certificate templates. Mirrors assets/editor.js. */
final class Template
{
    private const TEXT = ['name', 'title', 'hours', 'date', 'trainer', 'org', 'code', 'text'];
    public const MAX_IMAGE = 4_500_000;

    /** Accepts only a data: URI whose bytes really are a PNG, JPEG or WebP image. */
    public static function image(string $uri, int $max = self::MAX_IMAGE): ?string
    {
        if (strlen($uri) > $max || !preg_match('#^data:image/(?:png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$#D', $uri, $m)) {
            return null;
        }
        $bytes = base64_decode($m[1], true);
        $info = $bytes === false ? false : @getimagesizefromstring($bytes);
        if ($info === false || !in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }
        return 'data:' . $info['mime'] . ';base64,' . base64_encode($bytes);
    }

    /**
     * Rebuilds the layout from known fields only, so nothing unexpected reaches the page.
     *
     * @return array{orient: string, items: array<int, array<string, mixed>>}|null
     */
    public static function layout(string $json): ?array
    {
        $in = json_decode($json, true, 6);
        if (!is_array($in) || !is_array($in['items'] ?? null) || count($in['items']) > 40) {
            return null;
        }
        $num = static fn (mixed $v, float $min, float $max): float => round(min($max, max($min, is_numeric($v) ? (float) $v : $min)), 2);
        $items = [];
        foreach ($in['items'] as $i) {
            $type = is_array($i) ? ($i['type'] ?? null) : null;
            if (!in_array($type, [...self::TEXT, 'qr', 'sign'], true)) {
                return null;
            }
            $item = ['type' => $type, 'x' => $num($i['x'] ?? 0, 0, 98), 'y' => $num($i['y'] ?? 0, 0, 98), 'w' => $num($i['w'] ?? 20, 3, 100)];
            if ($type === 'sign') {
                $item['img'] = self::image(is_string($i['img'] ?? null) ? $i['img'] : '', 1_500_000);
                if ($item['img'] === null) {
                    return null;
                }
            } elseif ($type !== 'qr') {
                $color = $i['color'] ?? '';
                $item += [
                    'size' => $num($i['size'] ?? 13, 6, 90),
                    'color' => is_string($color) && preg_match('/^#[0-9a-f]{6}$/iD', $color) ? $color : '#1d2433',
                    'font' => ($i['font'] ?? '') === 'kufi' ? 'kufi' : 'plex',
                    'align' => in_array($i['align'] ?? '', ['left', 'right'], true) ? $i['align'] : 'center',
                    'bold' => !empty($i['bold']),
                ];
                if ($type === 'text') {
                    $item['text'] = mb_substr(is_string($i['text'] ?? null) ? $i['text'] : '', 0, 300);
                }
            }
            $items[] = $item;
        }
        return ['orient' => ($in['orient'] ?? '') === 'p' ? 'p' : 'l', 'items' => $items];
    }

    /**
     * Images go in one stylesheet, not in every page, so printing 500 certificates stays light.
     *
     * @param array<string, mixed> $template
     */
    public static function css(array $template): string
    {
        $css = '@page{size:A4 ' . ($template['layout']['orient'] === 'p' ? 'portrait' : 'landscape') . ';margin:0}';
        if ($template['image'] !== '') {
            $css .= '.certificate.custom{background-image:url("' . $template['image'] . '")}';
        }
        foreach ($template['layout']['items'] as $n => $i) {
            if ($i['type'] === 'sign') {
                $size = getimagesizefromstring((string) base64_decode(substr($i['img'], strpos($i['img'], ',') + 1))) ?: [3, 1];
                $css .= '.sig' . $n . '{aspect-ratio:' . $size[0] . '/' . $size[1] . ';background:url("' . $i['img'] . '") center/100% 100% no-repeat}';
            }
        }
        return '<style>' . $css . '</style>';
    }

    /**
     * @param array<string, mixed> $template
     * @param array<string, string> $data plain-text values, plus "qr" as SVG
     */
    public static function html(array $template, array $data, string $lang): string
    {
        $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $out = '';
        foreach ($template['layout']['items'] as $n => $i) {
            $box = 'left:' . $i['x'] . '%;top:' . $i['y'] . '%;width:' . $i['w'] . '%;';
            if ($i['type'] === 'sign') {
                $out .= '<div class="el sig' . $n . '" style="' . $box . '"></div>';
                continue;
            }
            if ($i['type'] === 'qr') {
                $out .= '<div class="el" style="' . $box . '">' . $data['qr'] . '</div>';
                continue;
            }
            $text = $i['type'] === 'text'
                ? (string) preg_replace_callback('/\{(name|title|hours|date|trainer|org|code)\}/', static fn (array $m): string => $data[$m[1]], $i['text'])
                : $data[$i['type']];
            $out .= '<div class="el' . ($i['type'] === 'name' ? ' fit' : '') . '" style="' . $box . 'font-size:' . $i['size'] . 'pt;color:' . $i['color']
                . ';text-align:' . $i['align'] . ';font-weight:' . ($i['bold'] ? 600 : 400) . ';font-family:' . ($i['font'] === 'kufi' ? 'Kufi,' : '') . 'Plex,sans-serif">'
                . '<span' . ($i['type'] === 'code' ? ' dir="ltr"' : '') . '>' . $h($text) . '</span></div>';
        }
        return '<article class="certificate custom' . ($template['layout']['orient'] === 'p' ? ' portrait' : '') . '" lang="' . $lang . '" dir="' . ($lang === 'ar' ? 'rtl' : 'ltr') . '">' . $out . '</article>';
    }
}
