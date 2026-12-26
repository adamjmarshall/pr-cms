<?php

namespace AdamMarshall\FilamentCms\Http\Middleware;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends visitors on from old addresses. It only acts once the website has found nothing at the
 * address, so it can't get in the way of a page that exists.
 */
class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404
            || ! $request->isMethod('GET') && ! $request->isMethod('HEAD')
            || ! FilamentCmsPlugin::find()?->hasRedirects()) {
            return $response;
        }

        $redirect = Redirect::findFor($request->getPathInfo());

        // The CMS doesn't let loops be saved, but the domain they were checked against may have changed.
        if ($redirect === null || Redirect::loops($redirect->from, $redirect->to, Redirect::savedLookup())) {
            return $response;
        }

        $to = $redirect->to;

        // Keeps the likes of campaign tracking, unless the new address has its own.
        if (($query = $request->getQueryString()) !== null && ! str_contains($to, '?')) {
            [$address, $fragment] = explode('#', $to, 2) + [1 => null];
            $to = "{$address}?{$query}".($fragment === null ? '' : "#{$fragment}");
        }

        if (str_starts_with($to, '/')) {
            $to = $request->root().$to;
        }

        $to = preg_replace_callback('/[^\x21-\x7e]/', fn (array $match): string => rawurlencode($match[0]), $to);

        return redirect()->away($to, $redirect->permanent ? 301 : 302, [
            // Browsers otherwise remember permanent redirects for good, even if a page is added there later.
            'Cache-Control' => $redirect->permanent ? 'max-age=3600' : 'no-cache, private',
        ]);
    }
}
