<?php
declare(strict_types=1);

namespace Serapha\Routing;

use Serapha\Utils\Utils;

final class UrlGenerator
{
    /**
     * Build a path-only URL that respects the script directory and the routing mode.
     * Absolute URLs are returned unchanged.
     *
     * @param string $path
     * @return string
     */
    public static function to(string $path): string
    {
        if (preg_match('#^(?:[a-z][a-z0-9+.\-]*:|//)#i', $path) === 1) {
            return $path;
        }

        $fragment = '';
        $fragmentPos = strpos($path, '#');
        if ($fragmentPos !== false) {
            $fragment = substr($path, $fragmentPos);
            $path = substr($path, 0, $fragmentPos);
        }

        $rewrite = Utils::isRewriteEnabled();
        if (!$rewrite) {
            // The router strips everything after the first '&', so join the query with it
            $path = preg_replace('/\?/', '&', $path, 1);
        }

        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        $prefix = $rewrite ? '' : '?/';

        return $base . '/' . $prefix . ltrim($path, '/') . $fragment;
    }
}
