<?php

namespace App\Helpers;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class MarkdownHelper
{
    /**
     * Render user-written Markdown. Raw HTML is removed and single line breaks are kept.
     */
    public static function toHtml(?string $markdown): HtmlString
    {
        return new HtmlString(trim(Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br />\n"],
        ])));
    }

    /**
     * Markdown as plain text, for previews and exports that cannot show formatting.
     */
    public static function toText(?string $markdown): string
    {
        $html = preg_replace(['/<li>\s*(<p>)?/', '/<br \/>\n?/', '/<\/(p|li|h\d|ul|ol)>/'], ['• ', "\n", "\n"], self::toHtml($markdown)->toHtml());

        return trim((string) preg_replace("/\n\s*\n\s*(?=•)|\n{3,}/", "\n", html_entity_decode(strip_tags((string) $html), ENT_QUOTES)));
    }
}
