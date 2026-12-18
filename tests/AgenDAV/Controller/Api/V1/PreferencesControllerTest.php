<?php

declare(strict_types=1);

namespace AgenDAV\Controller\Api\V1;

use AgenDAV\Controller\Preferences as WebPreferences;
use AgenDAV\Data\Preferences;
use AgenDAV\Repositories\PreferencesRepository;
use AgenDAV\UserContext;
use DI\Container;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use Slim\Psr7\Response;

final class PreferencesControllerTest extends TestCase
{
    public function testCalendarPreferencesUseTheSameStoreAsTheExistingSettingsForm(): void
    {
        $context = new UserContext();
        $context->setPreferences(new Preferences([
            'language' => 'de', 'timezone' => 'Europe/Berlin',
            'default_calendar' => '/existing', 'date_format' => 'd/m/Y', 'time_format' => '24',
            'weekstart' => 1, 'show_week_nb' => true, 'default_view' => 'month',
            'default_reminder' => ['count' => 15, 'unit' => 'minutes'],
        ]));
        $session = new class {
            public function get(string $key): string
            {
                return $key === 'username' ? 'member@example.test' : 'unexpected';
            }
        };
        $repo = $this->createMock(PreferencesRepository::class);
        $repo->expects(self::once())->method('save')->with('member@example.test', self::callback(
            static fn (Preferences $settings): bool =>
                $settings->get('default_view') === 'week'
                && $settings->get('default_calendar') === '/existing'
                && $settings->get('default_reminder') === ['count' => 15, 'unit' => 'minutes'],
        ));
        $controller = new PreferencesController(new WebPreferences(new Container([
            UserContext::class => $context, 'session' => $session, 'preferences.repository' => $repo,
        ])));
        $request = (new ServerRequestFactory())->createServerRequest('PATCH', '/api/v1/preferences')
            ->withHeader('Content-Type', 'application/json');
        $invalid = $request->withBody((new StreamFactory())->createStream('{"default_calendar":"/foreign"}'));
        self::assertSame(422, $controller->update($invalid, new Response())->getStatusCode());

        $patch = $request->withBody((new StreamFactory())->createStream('{"default_view":"week","working_hours_end":"24:00"}'));
        $response = $controller->update($patch, new Response());
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        $result = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR)['preferences'];
        self::assertSame('week', $result['default_view']);
        self::assertTrue($result['show_week_nb']);
        self::assertSame('24:00', $result['working_hours_end']);
        self::assertArrayNotHasKey('default_calendar', $result);
    }
}
