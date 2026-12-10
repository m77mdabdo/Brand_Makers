# {{ __('site.brand.name', [], 'en') }}

User-agent: *
Allow: /

# Staff-only areas. Disallow is a crawling hint, NOT access control —
# every one of these is gated by auth/admin middleware server-side, and
# listing them here only keeps them out of search results.
Disallow: /dashboard
Disallow: /login
Disallow: /forgot-password
Disallow: /reset-password
Disallow: /confirm-password
Disallow: /verify-email
Disallow: /profile

# The time-on-page beacon. A POST-only endpoint with nothing to index —
# listing it stops a crawler wasting a request discovering that.
Disallow: /_visitor

# Generated from the routes that actually exist — see SitemapController.
# Absolute, as the robots.txt standard requires; built from APP_URL so
# it follows the domain the site is deployed on.
Sitemap: {{ route('sitemap') }}
