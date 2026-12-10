# December 2026 review

Every change from the December 2026 review of the public site and the
dashboard. Each section names the problem, what changed, and the test that
guards it. Screenshots were taken from the running app at 1366 px (laptop),
768 px (tablet) and 390 px (phone).

Test suite after the review: **1,449 passed, 1 skipped, 5,143 assertions**
(`php artisan test`).

---

## 1. Arabic framework messages

**Problem.** Laravel's validation, login, password and pagination messages
came out in English (or as raw keys) on the Arabic site.

**Change.** Added `lang/ar/validation.php`, `auth.php`, `passwords.php` and
`pagination.php`, with Arabic names for every form field. Bilingual dashboard
fields (`name.ar`, `summary.en`, …) are named in words in both languages
(`lang/en/validation.php` holds only those names; Laravel's English messages
still apply underneath).

**Tests.** `tests/Feature/ArabicMessagesTest.php`

<img src="screenshots/fix-arabic-validation.jpg" alt="Contact form showing Arabic validation errors" width="70%">

<img src="screenshots/fix-dashboard-field-errors.jpg" alt="Dashboard service form showing readable Arabic field errors" width="100%">

---

## 2. Closing call to action

**Problem.** The band at the bottom of inner pages showed a raw translation
key on its button and did not lead to booking.

**Change.** New `site.booking.cta` text in both languages; the button opens
the booking page. The blog lead text was also missing and is now written.

**Tests.** `tests/Feature/Public/PublicTranslationKeysTest.php` loads every
public page in Arabic and English and fails on any raw key.

<img src="screenshots/fix-cta-band.jpg" alt="Closing band with a Book your session button" width="100%">

---

## 3. Field errors in the dashboard

**Problem.** Errors under bilingual inputs, settings and booking hours were
never shown, because the error key was built with escaped quotes.

**Change.** `components/dashboard/translatable-field.blade.php`,
`dashboard/settings/edit.blade.php` and
`dashboard/booking-availability/edit.blade.php` now read
`$errors->get($name.'.'.$locale)` directly.

**Tests.** `tests/Feature/Dashboard/TranslatableFieldErrorsTest.php`

(See the dashboard screenshot under section 1: each error sits under its
field.)

---

## 4. Proxy trust and rate limits

**Problem.** The app trusted every proxy, so anyone could send a fake
`X-Forwarded-For` header and get a fresh rate-limit bucket on every request.

**Change.** `config/trustedproxy.php` trusts nothing unless `TRUSTED_PROXIES`
is set. `.env.example` and `docs/DEPLOYMENT.md` explain when to set it.
Checked against the running app: with spoofed headers the sixth contact
submission now gets `429 Too Many Requests`.

**Tests.** `tests/Feature/HardeningTest.php`

---

## 5. PHP version

**Problem.** `composer.json` allowed PHP 8.2, but the lock file needs 8.4,
so `composer install` failed on 8.2/8.3 with a confusing error.

**Change.** `"php": "^8.4"` in `composer.json` (lock hash updated); README and
deployment guide say 8.4.

---

## 6. Order tracking for clients

**Problem.** Nothing on the site linked to the order tracker, and staff had no
ready message to send a client after creating an order.

**Change.** A button to the tracker on the home page; footer links to
Packages, FAQs, Countries and Order tracking; `/track?ref=…` pre-fills the
reference. After an order is created (or its code reissued) the dashboard
shows a ready client message with **Copy** and **Send on WhatsApp**. The code
is kept out of the link on purpose, so it never lands in browser history or
server logs.

**Tests.** `OrderTrackerTest`, `OrderManagementTest`, `HomepageTest`

<img src="screenshots/fix-footer-links.jpg" alt="Footer with links to packages, FAQs, countries and order tracking" width="100%">

<img src="screenshots/fix-order-client-message.jpg" alt="Dashboard order page with the ready client message, copy and WhatsApp buttons (demo data)" width="80%">

---

## 7. SEO

**Change.**

- The sitemap lists Activities, Why Saudi Arabia, Order tracking, every
  active service and every live article, with `lastmod`.
- `robots.txt` is a route, so its `Sitemap:` line is always an absolute URL
  on the right domain.
- Structured data (schema.org): ProfessionalService on every page,
  BreadcrumbList, FAQPage, Article and Service. Output is encoded so content
  can never close the script tag.

**Tests.** `HardeningTest` (robots, sitemap, structured data)

---

## 8. Accounts and error pages

**Change.**

- Login, register, password and profile screens are translated
  (`lang/ar.json`).
- "Forgot password" gives the same answer whether or not the email exists,
  so the form can't be used to find out who has an account.
- `/en/...` error pages show in English.
- A designed 405 page (for example opening `/logout` directly).
- The last admin account can't be deleted.

**Tests.** `Auth/PasswordResetPrivacyTest`, `ErrorPagesTest`, `ProfileTest`

<img src="screenshots/fix-password-reset.jpg" alt="Forgot password page showing a neutral confirmation" width="100%">

<img src="screenshots/fix-405-page.jpg" alt="Designed 405 error page" width="100%">

---

## 9. Dashboard wording

**Change.** Enquiries and orders are named apart («الاستفسارات» /
«الطلبات»); missing labels added (phone, journey events for booking and
estimate submissions); comment counts use correct Arabic plurals; each
dashboard tab title names its section.

**Tests.** `tests/Feature/Dashboard/JourneyLabelsTest.php`

<img src="screenshots/fix-dashboard-wording.jpg" alt="Dashboard enquiries list with the new wording" width="100%">

---

## 10. Terms and the cost FAQ

**Change.** The Terms page is rewritten for a company-formation business
(government fees, the client's documents, intellectual property of the site
only). The cost answer in the FAQ links to Packages and the cost estimator
instead of quoting fixed prices that would go stale. A migration updates
existing databases, and only rows that still hold the original wording, so
anything an admin has edited is left alone.

**Tests.** `tests/Feature/ContentRefreshMigrationTest.php`

---

## 11. Photos and video

**Problem.** The site had no photography: services, articles and pages were
text-only.

**Change.**

- 18 licensed photos (Unsplash) and one short video (Pexels), each chosen for
  what it illustrates and none shared with the Creative Mark or Bawabat
  Tasees sites. Sources: [media-credits.md](media-credits.md).
- Photos ship as WebP at 480 / 800 / 1200 / 1600 / 1920 px (4.6 MB in
  total; the largest single file is 263 KB, and a phone usually gets the
  480 px file). The new `<x-picture>` component reads
  `public/images/manifest.json` and writes `srcset`, `sizes`, `width` and
  `height`, so phones download the small file and the page never jumps while
  images load. Images below the fold load lazily; the first image on a page
  loads with high priority.
- An image uploaded in the dashboard always replaces the shipped one.
- Social previews (Open Graph) use the same photo.
- The consultation video (720p 505 KB, 480p 245 KB) only starts once it is on
  screen, has a pause button, has no sound, and never plays for visitors who
  ask for reduced motion: they see the still poster.
- Home article cards now link to their articles.

**Checked.** Every public page at 1366, 768 and 390 px: no horizontal
overflow, no broken image, no image without dimensions, no script error; 0
axe accessibility violations on 15 key pages.

**Tests.** `tests/Feature/Public/ShippedMediaTest.php`: every manifest entry
has its files, every photo has alt text in both languages, every seeded
service/article/page has a photo, the component output, the home page video.

### Home: services

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/home-services-laptop.jpg" alt="Home services, laptop"> | <img src="screenshots/home-services-tablet.jpg" alt="Home services, tablet"> | <img src="screenshots/home-services-phone.jpg" alt="Home services, phone"> |

### Home: why invest in Saudi Arabia

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/home-why-saudi-laptop.jpg" alt="Why Saudi, laptop"> | <img src="screenshots/home-why-saudi-tablet.jpg" alt="Why Saudi, tablet"> | <img src="screenshots/home-why-saudi-phone.jpg" alt="Why Saudi, phone"> |

### Home: booking band with the consultation video

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/home-booking-laptop.jpg" alt="Booking band, laptop"> | <img src="screenshots/home-booking-tablet.jpg" alt="Booking band, tablet"> | <img src="screenshots/home-booking-phone.jpg" alt="Booking band, phone"> |

### Home: articles

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/home-articles-laptop.jpg" alt="Home articles, laptop"> | <img src="screenshots/home-articles-tablet.jpg" alt="Home articles, tablet"> | <img src="screenshots/home-articles-phone.jpg" alt="Home articles, phone"> |

### Services, a service page, the blog and About

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/services-laptop.jpg" alt="Services, laptop"> | <img src="screenshots/services-tablet.jpg" alt="Services, tablet"> | <img src="screenshots/services-phone.jpg" alt="Services, phone"> |
| <img src="screenshots/service-laptop.jpg" alt="Service page, laptop"> | <img src="screenshots/service-tablet.jpg" alt="Service page, tablet"> | <img src="screenshots/service-phone.jpg" alt="Service page, phone"> |
| <img src="screenshots/articles-laptop.jpg" alt="Blog, laptop"> | <img src="screenshots/articles-tablet.jpg" alt="Blog, tablet"> | <img src="screenshots/articles-phone.jpg" alt="Blog, phone"> |
| <img src="screenshots/about-laptop.jpg" alt="About, laptop"> | <img src="screenshots/about-tablet.jpg" alt="About, tablet"> | <img src="screenshots/about-phone.jpg" alt="About, phone"> |

### English home

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/en-home-laptop.jpg" alt="English home, laptop"> | <img src="screenshots/en-home-tablet.jpg" alt="English home, tablet"> | <img src="screenshots/en-home-phone.jpg" alt="English home, phone"> |

---

## 12. Home hero: a film across the Kingdom

**Change.** The hero now plays a 20-second film behind the headline, from
heritage to the future: Najdi heritage, AlUla's Elephant Rock, the Edge of
the World, Al-Rahma mosque on the Jeddah sea, and the Kingdom Centre under a
pink sky. Each scene has a slow camera move, the scenes crossfade, and the
end flows back into the start, so the loop never jumps. The name of the
place on screen shows in the corner and changes with each scene.

- Phones and upright tablets get their own tall cut (720x1280, 1.2 MB),
  framed for each subject; large screens get 1080p (2.3 MB); the rest 720p
  (2.1 MB).
- A still poster paints first (31 KB, 14 KB on phones). The video downloads
  only when the hero is on screen, stops when it scrolls away or the tab is
  hidden, and never plays for visitors who ask for reduced motion: they keep
  the poster.
- A pause button, and the hero is described once for screen readers.
- Readability measured, not guessed: across 40 frames of the film, against
  the brightest 0.5% of pixels behind each line, the headline holds 5.6:1 or
  better and the paragraph 5.5:1 or better on phone, tablet and laptop
  (WCAG AA needs 4.5:1).
- None of the five photos is used on Creative Mark or Bawabat Tasees.
  Credits: [media-credits.md](media-credits.md).

**Tests.** `ShippedMediaTest`: files exist, the three encodings and their
screen rules, no autoplay attribute, reduced-motion check, poster, pause
button, place names in both languages.

The five scenes as they appear on a laptop:

<img src="screenshots/hero-film-scenes.jpg" alt="The five scenes of the hero film on a laptop" width="100%">

| Laptop | Tablet | Phone |
|---|---|---|
| <img src="screenshots/hero-film-laptop.jpg" alt="Hero film, laptop"> | <img src="screenshots/hero-film-tablet.jpg" alt="Hero film, tablet"> | <img src="screenshots/hero-film-phone.jpg" alt="Hero film, phone"> |

---

## 13. Language button named by what it shows

**Problem.** The site and dashboard language buttons show "English" (or
«العربية») but told screen readers "Change language", so a voice-control user
saying "English" could not press it (WCAG 2.5.3, found by axe).

**Change.** The visible word is now part of the button's name, with the
purpose added for screen readers only. axe now reports **0 violations** on 12
key pages at laptop, tablet and phone widths (36 checks).

**Tests.** `HomepageTest::test_the_language_switch_is_named_by_the_word_it_shows`

---

## 14. Every card on the home page leads somewhere

**Problem.** The value, activity and "why Saudi" cards on the home page,
the package cards and the order-tracker illustration were text only:
clicking them did nothing.

**Change.**

| Card | Opens |
|---|---|
| End-to-end formation | All services |
| 100% foreign ownership | Why Saudi Arabia, the foreign-ownership card |
| Fast and transparent | Packages and prices |
| Post-formation support | The post-formation services page |
| Each activity (commercial, industrial, agricultural, services) | Its card on the Activities page |
| Each reason to invest | Its card on the Why Saudi Arabia page |
| A package (anywhere on the card) | The packages page with that package already chosen in the enquiry form |
| Order-tracker illustration | The order-tracking page |

The card a visitor arrives at is outlined, and every card on the Activities
and Why Saudi pages now ends with links that go deeper: the matching service
or article, the cost estimator, or booking (`app/Support/SectionLinks.php`).
A service that is switched off or an article that is not live is left out,
so no card can link to a missing page; all targets load in two queries.

Also fixed on the way: on the packages page the enquiry form forgot which
package was chosen after a failed submission (Alpine reset the select).

**Checked.** In a real browser, Arabic and English: every card clicked,
landing page and section confirmed, every follow-up link loaded (134 checks,
0 failures); axe 0 violations on the landing pages at laptop and phone.

**Tests.** `tests/Feature/Public/ClickableCardsTest.php`

| Home: value cards | Home: activity cards (hover) |
|---|---|
| <img src="screenshots/cards-values-laptop.jpg" alt="Value cards with Learn more links"> | <img src="screenshots/cards-activities-laptop.jpg" alt="Activity cards, one hovered"> |

| Activities page, arrived at «Commercial» | Why Saudi page, arrived at «Foreign ownership» |
|---|---|
| <img src="screenshots/landing-activities-laptop.jpg" alt="Activities page with the commercial card outlined and its links"> | <img src="screenshots/landing-why-saudi-laptop.jpg" alt="Why Saudi page with the foreign ownership card outlined"> |

| Phone: Activities | Phone: Why Saudi |
|---|---|
| <img src="screenshots/landing-activities-phone.jpg" alt="Activities page on a phone" width="300"> | <img src="screenshots/landing-why-saudi-phone.jpg" alt="Why Saudi page on a phone" width="300"> |

---

## Still to do on the server

These need the live server or real accounts and can't be done in code:

- PHP 8.4 on the host.
- `APP_DEBUG=false`, `APP_ENV=production`, and `APP_URL` set to the real domain.
- `TRUSTED_PROXIES` only if the site sits behind a proxy or CDN (see
  `docs/DEPLOYMENT.md`).
- Mail (SMTP) settings, so booking and password emails are sent.
- The scheduler cron entry and a queue worker.
- `php artisan migrate --force` once, to apply the Terms/FAQ content update.
- Contact details in Settings and real prices in the cost estimator.
