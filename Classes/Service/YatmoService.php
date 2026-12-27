<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\Service;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;
use Yatmo\YatmoMap\Rendering\IframeUrl;
use Yatmo\YatmoMap\Rendering\PoisRenderer;
use Yatmo\YatmoMap\Rendering\TextRenderer;

/**
 * Calls the Yatmo API (https://<country>.yatmo.com) with the extension settings and caches the answers:
 * the neighbourhood text (every language of the country) and the places of a position, for the configured
 * number of days; an address lookup for 90 days (1 hour when not found). Outages are never cached.
 */
class YatmoService
{
    /** @var array<string, mixed>|null */
    private ?array $settings = null;

    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly FrontendInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        if ($this->settings === null) {
            try {
                $this->settings = (array) $this->extensionConfiguration->get('yatmo_map');
            } catch (\Throwable) {
                $this->settings = [];
            }
        }

        return $this->settings;
    }

    public function country(?string $override = null): string
    {
        return strtoupper((string) ($override ?: ($this->settings()['country'] ?? 'BE')));
    }

    /** The language: the argument, else the setting, else the current site language, else EN. */
    public function language(?string $override = null): string
    {
        $language = $override ?: ($this->settings()['language'] ?? '');
        if ($language === '') {
            $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
            $siteLanguage = $request?->getAttribute('language');
            $language = $siteLanguage ? (string) $siteLanguage->getLocale()->getLanguageCode() : 'EN';
        }

        $language = strtoupper(substr((string) $language, 0, 3)) ?: 'EN';

        // TYPO3 calls Norwegian Bokmal "nb" and Nynorsk "nn"; Yatmo serves both as NO.
        return in_array($language, ['NB', 'NN'], true) ? 'NO' : $language;
    }

    /**
     * The map iframe HTML for a position, or '' without a key.
     *
     * @param array<string, mixed> $arguments ViewHelper arguments
     */
    public function map(float $latitude, float $longitude, array $arguments = []): string
    {
        $settings = $this->settings();
        if (trim((string) ($settings['licenseKey'] ?? '')) === '') {
            $this->logger->warning('Yatmo: no licence key in the extension settings');

            return '';
        }
        $arguments['country'] = $this->country($arguments['country'] ?? null);
        $arguments['language'] = $this->language($arguments['language'] ?? null);
        $params = IframeUrl::params($latitude, $longitude, $settings, $arguments);

        return IframeUrl::html(IframeUrl::url($params), (string) ($arguments['height'] ?? $settings['height'] ?? '560'), (string) ($arguments['title'] ?? 'Map and neighbourhood of the property'), (string) ($arguments['class'] ?? ''));
    }

    /**
     * The neighbourhood text as HTML, cached, '' when unavailable.
     *
     * @param string[] $paragraphs
     */
    public function text(float $latitude, float $longitude, array $paragraphs = [], ?string $heading = null, ?string $titles = null, ?string $language = null, string $class = ''): string
    {
        $settings = $this->settings();
        $raw = $this->summaryText($this->country(), $latitude, $longitude);
        if ($raw === null) {
            return '';
        }

        return TextRenderer::html($raw, $this->language($language), $paragraphs, $heading ?: (string) ($settings['textHeading'] ?? 'h3'), $titles ?: (string) ($settings['textTitles'] ?? 'street-city'), $class);
    }

    /**
     * The nearest places as HTML, cached, '' when unavailable.
     *
     * @param string[] $categories
     */
    public function pois(float $latitude, float $longitude, array $categories = [], string $mode = 'walking', int $limit = 1, string $heading = 'h3', ?string $language = null, string $class = ''): string
    {
        $raw = $this->summary($this->country(), $latitude, $longitude, $this->language($language));
        if ($raw === null) {
            return '';
        }

        return PoisRenderer::html($raw, $categories, $mode, $limit, $heading, $class);
    }

    /** @return array<string, mixed>|null */
    public function summaryText(string $country, float $latitude, float $longitude): ?array
    {
        return $this->cached('text-' . $country . '-' . $this->position($latitude, $longitude), fn () => $this->getJson($country, 'Summary/text', ['latitude' => number_format($latitude, 7, '.', ''), 'longitude' => number_format($longitude, 7, '.', ''), 'language' => 'EN']));
    }

    /** @return array<string, mixed>|null */
    public function summary(string $country, float $latitude, float $longitude, string $language): ?array
    {
        return $this->cached('summary-' . $country . '-' . $language . '-' . $this->position($latitude, $longitude), fn () => $this->getJson($country, 'summary', ['latitude' => number_format($latitude, 7, '.', ''), 'longitude' => number_format($longitude, 7, '.', ''), 'language' => $language]));
    }

    /** @return array{lat: float, lng: float}|null */
    public function geocode(string $address, ?string $country = null): ?array
    {
        $address = trim($address);
        if ($address === '') {
            return null;
        }
        $country = $this->country($country);
        $identifier = 'geo-' . $country . '-' . md5(mb_strtolower($address));
        $cached = $this->cache->get($identifier);
        if (is_array($cached)) {
            return isset($cached['lat'], $cached['lng']) ? $cached : null;
        }
        $data = $this->getJson($country, 'geolocation', ['address' => $address, 'language' => 'EN']);
        if ($data === null) {
            return null;
        }
        $coordinates = $data['features'][0]['geometry']['coordinates'] ?? null;
        if (is_array($coordinates) && isset($coordinates[0], $coordinates[1])) {
            $found = ['lat' => (float) $coordinates[1], 'lng' => (float) $coordinates[0]];
            $this->cache->set($identifier, $found, [], 90 * 86400);

            return $found;
        }
        $this->cache->set($identifier, [], [], 3600);

        return null;
    }

    private function position(float $latitude, float $longitude): string
    {
        return number_format($latitude, 6, '.', '') . '-' . number_format($longitude, 6, '.', '');
    }

    /**
     * @param callable(): (array<string, mixed>|null) $load
     * @return array<string, mixed>|null
     */
    private function cached(string $identifier, callable $load): ?array
    {
        $days = (int) ($this->settings()['cacheDays'] ?? 30);
        $identifier = preg_replace('/[^a-zA-Z0-9_%\-]/', '_', $identifier) ?? $identifier;
        if ($days > 0) {
            $hit = $this->cache->get($identifier);
            if (is_array($hit) && $hit !== []) {
                return $hit;
            }
        }
        $value = $load();
        if ($value !== null && $days > 0) {
            $this->cache->set($identifier, $value, [], $days * 86400);
        }

        return $value;
    }

    /**
     * @param array<string, string> $query
     * @return array<string, mixed>|null
     */
    private function getJson(string $country, string $path, array $query): ?array
    {
        $settings = $this->settings();
        $key = trim((string) ($settings['backendKey'] ?? '')) ?: trim((string) ($settings['licenseKey'] ?? ''));
        if ($key === '') {
            $this->logger->warning('Yatmo: no licence key in the extension settings');

            return null;
        }
        $url = 'https://' . strtolower($country) . '.yatmo.com/' . $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        try {
            $response = $this->requestFactory->request($url, 'GET', [
                'headers' => ['LicenseKey' => $key, 'Accept' => 'application/json', 'X-Yatmo-SDK' => 'yatmo-typo3/1.0.1'],
                'timeout' => 15,
                'http_errors' => false,
            ]);
            if ($response->getStatusCode() !== 200) {
                $this->logger->warning('Yatmo API {status} on {path}: {body}', ['status' => $response->getStatusCode(), 'path' => $path, 'body' => substr((string) $response->getBody(), 0, 300)]);

                return null;
            }
            $data = json_decode((string) $response->getBody(), true);

            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            $this->logger->warning('Yatmo unreachable: {message}', ['message' => $e->getMessage()]);

            return null;
        }
    }
}
