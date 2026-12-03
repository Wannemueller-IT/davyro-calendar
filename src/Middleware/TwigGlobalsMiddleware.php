<?php

namespace AgenDAV\Middleware;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Sets the global variables AgenDAV templates expect (title, logo, csrf_token,
 * lang, scripts, ...). Runs per-request because csrf_token and lang depend on
 * session state.
 */
class TwigGlobalsMiddleware implements MiddlewareInterface
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $twig = $this->container->get('twig');

        $twig->addGlobal('environment', $this->container->get('environment'));
        $twig->addGlobal('title', $this->container->get('site.title'));
        $twig->addGlobal('logo', $this->container->get('site.logo'));
        $twig->addGlobal('favicon', $this->container->get('site.favicon'));
        $twig->addGlobal('footer', $this->container->get('site.footer'));
        $twig->addGlobal('stylesheets', $this->container->get('stylesheets'));
        $twig->addGlobal('print_stylesheets', $this->container->get('print.stylesheets'));
        $twig->addGlobal('scripts', $this->container->get('scripts'));
        $twig->addGlobal(
            'davyro_shared_ui',
            is_file(dirname(__DIR__, 2).'/resources/public/assets/dist/davyro-ui/toast.js')
        );
        $translator = $this->container->get('translator');
        $locale = $translator->getLocale();
        $twig->addGlobal('lang', $locale);
        $translations = $translator->getCatalogue($locale)->all('messages');
        $twig->addGlobal('translations', $translations ?: $translator->getCatalogue('en')->all('messages'));

        $twig->addGlobal(
            'fullcalendar_languages',
            $this->container->has('fullcalendar.languages')
                ? $this->container->get('fullcalendar.languages')
                : []
        );

        $session = $this->container->get('session');
        $theme = (array) $session->get('davyro.theme', []);
        $colors = [];
        foreach (['primary_color' => '#613583', 'secondary_color' => '#0F766E'] as $key => $default) {
            $value = $theme[$key] ?? null;
            $colors[$key] = is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
        }
        $channels = array_map(fn ($value) => hexdec($value) / 255, str_split(substr($colors['primary_color'], 1), 2));
        $linear = array_map(fn ($value) => $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4, $channels);
        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        $colors['foreground'] = 1.05 / ($luminance + 0.05) >= ($luminance + 0.05) / 0.05918921929582411 ? '#FFFFFF' : '#111827';
        $twig->addGlobal('davyro_brand', $colors);
        $twig->addGlobal('davyro_color_mode', $session->get('davyro.color_mode', 'light'));
        $twig->addGlobal('davyro_embedded', (bool) $session->get('davyro.embedded', false));
        $twig->addGlobal('displayname', $session->has('displayname') ? $session->get('displayname') : '');
        $twig->addGlobal('calendar_subscriptions', $this->container->get('calendar.subscriptions'));
        $twig->addGlobal(
            'davyro_mail_url',
            $this->container->has('davyro.mail_url') ? $this->container->get('davyro.mail_url') : null
        );
        $twig->addGlobal(
            'davyro_hub_url',
            $this->container->has('davyro.hub_url') ? $this->container->get('davyro.hub_url') : null
        );
        $twig->addGlobal(
            'davyro_demo_credentials',
            $this->container->has('davyro.demo_credentials')
                ? $this->container->get('davyro.demo_credentials')
                : null
        );

        $twig->addGlobal(
            'csrf_token',
            $this->container->get('csrf.manager')->getToken($this->container->get('csrf.secret'))
        );

        return $handler->handle($request);
    }
}
