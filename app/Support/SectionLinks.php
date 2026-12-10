<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Service;

/**
 * Where each content card leads.
 *
 * The cards on the Activities and Why Saudi pages (and their copies on the
 * home page) are page sections keyed by a stable `key`. This maps each key
 * to the service, article or tool that goes deeper on the same subject, so
 * a visitor who is interested in a card always has somewhere to go next.
 *
 * Targets are looked up, never assumed: a service that is switched off or
 * an article that is not live is simply left out, so a card can never link
 * to a 404.
 */
class SectionLinks
{
    /**
     * section key => list of targets, in order.
     * A target is ['service', slug], ['article', slug] or ['route', name].
     */
    private const MAP = [
        // Activities
        'commercial' => [['service', 'commercial-registration'], ['route', 'estimator']],
        'industrial' => [['service', 'municipal-sector-licences'], ['route', 'estimator']],
        'agricultural' => [['service', 'foreign-investment-licence'], ['route', 'estimator']],
        'services' => [['service', 'consulting-and-studies'], ['route', 'estimator']],

        // Why Saudi Arabia
        'foreign-ownership' => [['article', 'full-foreign-ownership-activities'], ['service', 'foreign-investment-licence']],
        'incentives' => [['article', 'foreign-investment-licence-guide']],
        'vision-2030' => [['service', 'consulting-and-studies']],
        'growing-economy' => [['route', 'packages.index']],
        'location' => [['service', 'llc-formation']],
    ];

    /**
     * Resolved links for one section key.
     *
     * @return list<array{label: string, url: string}>
     */
    public static function for(?string $key): array
    {
        $links = [];

        foreach (self::MAP[$key] ?? [] as [$type, $target]) {
            $link = match ($type) {
                'service' => self::service($target),
                'article' => self::article($target),
                'route' => ['label' => __('site.section_links.'.$target), 'url' => lroute($target)],
            };

            if ($link !== null) {
                $links[] = $link;
            }
        }

        // Every card offers a next step, even one with nothing specific.
        if ($links === []) {
            $links[] = ['label' => __('site.section_links.booking'), 'url' => lroute('booking')];
        }

        return $links;
    }

    /** @return array{label: string, url: string}|null */
    private static function service(string $slug): ?array
    {
        $service = self::targets()['services'][$slug] ?? null;

        return $service ? ['label' => $service->name, 'url' => lroute('services.show', $service)] : null;
    }

    /** @return array{label: string, url: string}|null */
    private static function article(string $slug): ?array
    {
        $article = self::targets()['articles'][$slug] ?? null;

        return $article ? ['label' => $article->title, 'url' => lroute('articles.show', $article)] : null;
    }

    /**
     * Every linkable service and article, fetched in two queries for the
     * whole request rather than one query per card.
     *
     * @return array{services: array<string, Service>, articles: array<string, Article>}
     */
    private static function targets(): array
    {
        return once(fn () => [
            'services' => Service::query()->active()->whereIn('slug', self::slugs('service'))->get()->keyBy('slug')->all(),
            'articles' => Article::query()->live()->whereIn('slug', self::slugs('article'))->get()->keyBy('slug')->all(),
        ]);
    }

    /** @return list<string> */
    private static function slugs(string $type): array
    {
        return collect(self::MAP)->flatten(1)->where(0, $type)->pluck(1)->unique()->values()->all();
    }
}
