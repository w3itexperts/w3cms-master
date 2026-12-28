<?php

namespace App\Support;

/**
 * Removes the parts of submitted HTML that run script, and nothing else:
 *  - <script> elements,
 *  - on*="..." event attributes (onclick, onerror, onload, ...),
 *  - javascript:, vbscript: and data:text/html URLs in link/source attributes.
 *
 * It is deliberately narrow. Pages built with the page builder rely on
 * <iframe>, <style>, inline <svg> and the <%ME%> shortcodes, which a full
 * HTML purifier would delete; those are left untouched here.
 *
 * Called from the XssValidator middleware, so it covers every editor field
 * on every guard (blogs, pages, widgets, theme options, notification templates).
 */
class EditorHtml
{
    private const URL_ATTRIBUTES = 'href|src|srcset|action|formaction|xlink:href|data|poster|background|lowsrc|dynsrc|ping';

    public static function strip(string $html): string
    {
        if ($html === '' || strpos($html, '<') === false) {
            return $html;
        }

        /* <script>...</script> and stray opening/closing tags */
        $html = preg_replace('#<script\b[^>]*>.*?</script\s*>#is', '', $html) ?? $html;
        $html = preg_replace('#</?script\b[^>]*>?#i', '', $html) ?? $html;

        /* work tag by tag so text outside tags is never changed */
        return preg_replace_callback('#<[A-Za-z][^<>]*>#', function ($match) {
            $tag = $match[0];

            /* event handlers: on...= with a quoted or bare value; repeated until none is left */
            do {
                $tag = preg_replace('#([\s/"\'])on[a-z]{3,}\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]*)#i', '$1', $tag, -1, $count) ?? $tag;
            } while ($count > 0);

            /* script URLs, including ones hidden with entities, tabs or newlines */
            $tag = preg_replace_callback(
                '#\b('.self::URL_ATTRIBUTES.')(\s*=\s*)("[^"]*"|\'[^\']*\'|[^\s>]+)#i',
                function ($attribute) {
                    $value = trim($attribute[3], "\"'");
                    $probe = strtolower(preg_replace('/[\s\x00-\x20]+/', '', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

                    if (preg_match('#^(javascript|vbscript|livescript):#', $probe) || str_starts_with($probe, 'data:text/html') || str_starts_with($probe, 'data:image/svg')) {
                        return $attribute[1].$attribute[2].'"#"';
                    }

                    return $attribute[0];
                },
                $tag
            ) ?? $tag;

            return $tag;
        }, $html) ?? $html;
    }
}
