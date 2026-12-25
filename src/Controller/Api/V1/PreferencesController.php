<?php

declare(strict_types=1);

namespace AgenDAV\Controller\Api\V1;

use AgenDAV\Controller\Preferences;
use AgenDAV\DateHelper;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PreferencesController extends ApiController
{
    public function __construct(private readonly Preferences $preferences)
    {
    }

    public function read(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->json($response, $this->payload())->withHeader('Cache-Control', 'private, no-store');
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->guarded($response, function () use ($request, $response) {
            $changes = $this->body($request);
            foreach ($changes as $field => $value) {
                $valid = match ($field) {
                    'timezone' => is_string($value) && isset(DateHelper::getAllTimeZones()[$value]),
                    'weekstart' => in_array($value, [0, 1], true),
                    'default_view' => in_array($value, ['month', 'week', 'day', 'list'], true),
                    'show_week_nb', 'show_now_indicator', 'hide_weekends' => is_bool($value),
                    'working_hours_start', 'working_hours_end' => $value === null || (is_string($value) && (
                        preg_match('/^(?:[01][0-9]|2[0-3]):00$/D', $value) === 1
                        || ($field === 'working_hours_end' && $value === '24:00')
                    )),
                    default => false,
                };
                if (!$valid) {
                    throw new InvalidArgumentException('Invalid calendar preference: '.$field);
                }
            }

            if ($changes !== []) {
                $this->preferences->store($request, $changes + $this->payload()['preferences'], true);
            }

            return $this->read($request, $response);
        });
    }

    private function payload(): array
    {
        $values = $this->preferences->accountValues();
        return ['preferences' => [
            'timezone' => (string) ($values['timezone'] ?? 'UTC'),
            'weekstart' => (int) ($values['weekstart'] ?? 1),
            'default_view' => (string) ($values['default_view'] ?? 'month'),
            'show_week_nb' => (bool) ($values['show_week_nb'] ?? false),
            'show_now_indicator' => (bool) ($values['show_now_indicator'] ?? true),
            'hide_weekends' => (bool) ($values['hide_weekends'] ?? false),
            'working_hours_start' => $values['working_hours_start'] ?? null,
            'working_hours_end' => $values['working_hours_end'] ?? null,
        ]];
    }
}
