<?php
namespace Grav\Plugin;

use Grav\Common\Grav;
use Grav\Common\Twig\Extension\GravExtension;

class janolawTwigExtension extends GravExtension
{

    public function getName()
    {
        return 'janolawTwigExtension';
    }

    public function getFunctions(): array
    {
        return [
            new \Twig_SimpleFunction('janolaw', [$this, 'getCachedContent'])
        ];
    }

    /**
     * Timeout per HTTP request to janolaw.de, in seconds. The default_socket_timeout (60s) would otherwise
     * block the page - and worse, anything that renders several legal pages in one go, like a site search.
     */
    const HTTP_TIMEOUT = 5;

    /** How long (seconds) a failed fetch is cached, so an outage of janolaw.de neither hammers it nor sticks around. */
    const ERROR_CACHE_LIFETIME = 300;

    public function getCachedContent($type)
    {
        $cache = Grav::instance()['cache'];
        $cache_id = 'janolaw_' . $type . '_' . $this->getLanguage();
        $cached = $cache->fetch($cache_id);
        if ($cached) {
            return $cached;
        }

        [$output, $ok] = $this->getJanolawContent($type);
        $cache->save($cache_id, $output, $ok ? null : self::ERROR_CACHE_LIFETIME);

        return $output;
    }

    private function getLanguage()
    {
        $language = $this->grav['language'];
        return $language->getActive() ?: ($language->getDefault() ?: ($this->config->get('site.default_lang') ?: 'de'));
    }

    /**
     * @return array{0: string, 1: bool} [html or error notice, fetched successfully]
     */
    private function getJanolawContent($type)
    {
        $base_url = 'https://www.janolaw.de/agb-service/shops';
        $config = $this->config->get('plugins.janolaw');
        $language = $this->getLanguage();
        if ($language == 'en') { $language = 'gb'; }
        $shop = $base_url . '/' . ($config['userid'] ?? '') . '/' . ($config['shopid'] ?? '');

        $error = "<div class='notices red'><p><b>Server Error:</b>&nbsp;&nbsp;&nbsp;&nbsp;Document <u>".$type."</u> not found! Please contact your website administrator!</p></div>";
        $error_lang = "<div class='notices red'><p><b>Server Error:</b>&nbsp;&nbsp;&nbsp;&nbsp;Document <u>".$type."</u> with language <u>".$language."</u> not found! Please contact your website administrator!</p></div>";

        # v1: documents without a language folder
        [$status, $body] = $this->fetch($shop . '/' . $type . '_include.html');
        if ($status === 200) {
            return [$body, true];
        }

        # v2: documents below a language folder (the .pdf probe of the old v3 check hit the same URL, so it is gone)
        [$status, $body] = $this->fetch($shop . '/' . $language . '/' . $type . '_include.html');
        if ($status === 200) {
            $this->config->set('plugins.janolaw.version', 'v2');
            return [$body, true];
        }

        return [$status === 404 ? $error_lang : $error, false];
    }

    /**
     * One GET with a short timeout, retried once on a connection failure (janolaw.de occasionally drops a
     * connection out of a quick series of requests). Returns [HTTP status or 0 on network error, body].
     *
     * @return array{0: int, 1: string}
     */
    private function fetch($url)
    {
        $context = stream_context_create(['http' => ['timeout' => self::HTTP_TIMEOUT, 'ignore_errors' => true]]);
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $http_response_header = null;
            $body = @file_get_contents($url, false, $context);
            if ($body !== false && !empty($http_response_header) && preg_match('#^HTTP/\S+\s+(\d{3})#', $http_response_header[0], $m)) {
                return [(int)$m[1], $body];
            }
        }

        return [0, ''];
    }
}