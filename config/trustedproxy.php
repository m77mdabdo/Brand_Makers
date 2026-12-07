<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | The proxies whose X-Forwarded-* headers this application will believe.
    | Read by bootstrap/app.php.
    |
    | WHY THIS MATTERS. Behind a TLS-terminating load balancer, every request
    | reaches PHP over plain http. Without trusting the proxy:
    |
    |   - $request->secure() is false, so a `secure` session cookie is never
    |     sent and the session silently stops working over HTTPS;
    |   - route()/url() generate http:// links on an https:// site, which
    |     browsers then block as mixed content;
    |   - $request->ip() is the balancer's address, so rate limiting keys
    |     every visitor to the same bucket.
    |
    | THE DEFAULT IS NOBODY. Unset or empty, no proxy is trusted and
    | $request->ip() is the address that actually connected. That is the
    | only safe answer for a host with no balancer in front (Hostinger
    | shared hosting behind LiteSpeed): trusting '*' there lets any
    | visitor send X-Forwarded-For with a new address on every request,
    | which resets every IP-keyed rate limit — the contact form, the
    | booking form and the login throttle alike.
    |
    | BEHIND CLOUDFLARE OR ANOTHER BALANCER, list its addresses here
    | (comma-separated). Use '*' only behind a balancer that overwrites
    | inbound X-Forwarded-* headers and that is the sole way in.
    |
    */

    'proxies' => match (true) {
        env('TRUSTED_PROXIES') === '*' => '*',
        default => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES'))))),
    },

];
