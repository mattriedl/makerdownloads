<?php

namespace App\Support;

/**
 * Meta descriptions in whole sentences, 150–160 characters when the text allows (house SEO standard).
 * Sentences are kept or left out whole, so a description never ends mid-phrase ("ready for your.").
 */
class SeoText
{
    public const MIN = 150;

    public const MAX = 160;

    public static function fit(string $text, string $site = ''): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim($text)) ?: [];
        $out = '';
        foreach ($sentences as $s) {
            $next = $out === '' ? $s : $out.' '.$s;
            if (mb_strlen($next) > self::MAX) {
                break;
            }
            $out = $next;
        }
        if ($out === '') {
            // A single sentence longer than the limit: cut at a word, the only case that can't stay whole.
            $cut = mb_substr($text, 0, self::MAX - 1);
            $out = rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ') ?: self::MAX - 1), ' ,.;:-–').'.';
        }

        $extras = array_filter([$site !== '' ? "Free to download from {$site}." : null, 'Free to download.', 'Download now.', 'Ready to use.', 'No cost.']);
        foreach ($extras as $extra) {
            if (mb_strlen($out) >= self::MIN) {
                break;
            }
            if (! str_contains($out, $extra) && mb_strlen($out.' '.$extra) <= self::MAX) {
                $out .= ' '.$extra;
            }
        }

        return $out;
    }
}
