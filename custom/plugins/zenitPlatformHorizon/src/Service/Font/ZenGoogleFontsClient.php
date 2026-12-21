<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Loads a font family from the Google Fonts CSS API (css2) the same way a browser does.
 * Google splits the font into subsets with unicode-range, only latin and latin-ext are kept.
 *
 * @phpstan-type GoogleFontFile array{url: string, style: string, weightMin: int, weightMax: int, subset: string, unicodeRange: ?string}
 * @phpstan-type GoogleFamily array{family: string, files: list<GoogleFontFile>}
 */
class ZenGoogleFontsClient
{
    private const CSS_URL = 'https://fonts.googleapis.com/css2';

    // a current browser, otherwise Google delivers TTF instead of woff2
    private const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

    private const SUBSETS = ['latin', 'latin-ext'];

    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    /**
     * Requests all weights in normal and italic, Google only returns the existing ones.
     * Variable fonts return the same file for several weights, these are merged into a weight range.
     *
     * @return GoogleFamily
     */
    public function getFamily(string $family): array
    {
        $family = trim($family);

        if ($family === '' || !preg_match('/^[\p{L}\p{N} ]+$/u', $family)) {
            throw ZenGoogleFontsException::familyNotFound($family);
        }

        $styles = [];
        foreach ([0, 1] as $italic) {
            foreach (range(100, 900, 100) as $weight) {
                $styles[] = $italic . ',' . $weight;
            }
        }

        try {
            $response = $this->httpClient->request('GET', self::CSS_URL, [
                'query' => ['family' => $family . ':ital,wght@' . implode(';', $styles), 'display' => 'swap'],
                'headers' => ['User-Agent' => self::USER_AGENT],
                'timeout' => 15,
                'max_redirects' => 0,
            ]);

            $status = $response->getStatusCode();
            $css = $status === 200 ? $response->getContent() : '';
        } catch (\Throwable $e) {
            throw ZenGoogleFontsException::notReachable($e->getMessage());
        }

        if ($status === 400) {
            throw ZenGoogleFontsException::familyNotFound($family);
        }

        if ($status !== 200) {
            throw ZenGoogleFontsException::notReachable('HTTP ' . $status);
        }

        return $this->parseCss($css, $family);
    }

    public function download(string $url): string
    {
        if (!str_starts_with($url, 'https://fonts.gstatic.com/')) {
            throw ZenGoogleFontsException::notReachable('Invalid font URL ' . $url);
        }

        try {
            return $this->httpClient->request('GET', $url, ['timeout' => 15, 'max_redirects' => 0])->getContent();
        } catch (\Throwable $e) {
            throw ZenGoogleFontsException::notReachable($e->getMessage());
        }
    }

    /**
     * @return GoogleFamily
     */
    private function parseCss(string $css, string $requestedFamily): array
    {
        preg_match_all('#/\*\s*([a-z-]+)\s*\*/\s*@font-face\s*\{([^}]*)\}#', $css, $blocks, \PREG_SET_ORDER);

        $name = $requestedFamily;
        $files = [];

        foreach ($blocks as [, $subset, $block]) {
            if (!\in_array($subset, self::SUBSETS, true)
                || !preg_match('/font-weight:\s*(\d+)/', $block, $weight)
                || !preg_match('#url\((https://fonts\.gstatic\.com/[^)\s]+\.woff2)\)#', $block, $url)
            ) {
                continue;
            }

            if (preg_match('/font-family:\s*\'([^\']+)\'/', $block, $family)) {
                $name = $family[1];
            }

            $unicodeRange = preg_match('/unicode-range:\s*([^;]+)/', $block, $range)
                ? ZenFontFaceService::sanitizeUnicodeRange($range[1])
                : null;

            $file = &$files[$url[1]];
            $file ??= [
                'url' => $url[1],
                'style' => preg_match('/font-style:\s*italic/', $block) ? 'italic' : 'normal',
                'weightMin' => (int) $weight[1],
                'weightMax' => (int) $weight[1],
                'subset' => $subset,
                'unicodeRange' => $unicodeRange,
            ];
            $file['weightMin'] = min($file['weightMin'], (int) $weight[1]);
            $file['weightMax'] = max($file['weightMax'], (int) $weight[1]);
            unset($file);
        }

        if ($files === []) {
            throw ZenGoogleFontsException::familyNotFound($requestedFamily);
        }

        return ['family' => $name, 'files' => array_values($files)];
    }
}
