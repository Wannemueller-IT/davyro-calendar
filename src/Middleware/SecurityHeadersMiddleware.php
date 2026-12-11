<?php

namespace AgenDAV\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Container\ContainerInterface;

/**
 * Stamps a baseline of security headers on every response. Static assets
 * are served by Apache directly via .htaccess and never reach this layer.
 *
 * - X-Frame-Options + frame-ancestors lock out click-jacking iframes.
 * - X-Content-Type-Options stops MIME sniffing of /jssettings and /calendars.
 * - Referrer-Policy keeps full URLs off cross-origin Referer headers.
 * - CSP allows 'unsafe-inline' for scripts because parts/agendavjs.html ships
 *   one inline <script> block (translations + csrf token bootstrap) and for
 *   styles because login.html uses inline style attributes. Tightening either
 *   requires a template refactor — tracked separately.
 */
class SecurityHeadersMiddleware implements MiddlewareInterface
{
    private const CSP = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; "
        . "font-src 'self' data:; "
        . "connect-src 'self'; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'; "
        . "form-action 'self';";

    public function __construct(private readonly ?ContainerInterface $container = null)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        $csp = self::CSP;
        $hub = $this->container?->has('davyro.hub_url') ? $this->container->get('davyro.hub_url') : null;
        $url = is_string($hub) ? parse_url($hub) : false;
        $route = $request->getAttribute(\Slim\Routing\RouteContext::ROUTE);
        if (in_array($route?->getName(), ['suite.settings', 'calendar'], true) && is_array($url)
            && in_array($url['scheme'] ?? '', ['https', 'http'], true)
            && preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])$/iD', $url['host'] ?? '')) {
            $hubOrigin = $url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
            $csp .= " frame-src 'self' {$hubOrigin};";
        }
        $frameAllowed = $route?->getName() === 'account-settings.calendar'
            && $response->getStatusCode() === 200
            && is_array($url) && in_array($url['scheme'] ?? null, ['https', 'http'], true)
            && preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])$/iD', $url['host'] ?? '');
        if ($frameAllowed) {
            $origin = $url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
            $origins = $this->container?->has('session')
                ? $this->container->get('session')->get('davyro.settings_origins', [])
                : [];
            foreach ((array) $origins as $candidate) {
                if (is_string($candidate) && preg_match('~^https?://(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::[0-9]{1,5})?$~iD', $candidate)) {
                    $origin .= ' '.$candidate;
                }
            }
            $csp = str_replace("frame-ancestors 'self';", "frame-ancestors 'self' {$origin};", self::CSP);
            $response = $response->withHeader('Cache-Control', 'private, no-store');
        } else {
            $response = $response->withHeader('X-Frame-Options', 'SAMEORIGIN');
        }

        return $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'same-origin')
            ->withHeader('Content-Security-Policy', $csp);
    }
}
