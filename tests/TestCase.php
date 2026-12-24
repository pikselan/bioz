<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Application;
use Bioz\Core\Response;
use Bioz\Models\Plan;
use Bioz\Models\Subscription;
use Bioz\Services\AccountService;

abstract class TestCase
{
    const PASSWORD = 'rahasia-123';

    /** @var Application */
    protected $app;
    /** @var int */
    public $assertions = 0;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    protected function assertTrue($condition, string $message = 'condition is false'): void
    {
        $this->assertions++;
        if (!$condition) {
            throw new AssertionFailed($message);
        }
    }

    protected function assertSame($expected, $actual, string $message = ''): void
    {
        $this->assertTrue(
            $expected === $actual,
            trim($message . ' expected ' . var_export($expected, true) . ', got ' . var_export($actual, true))
        );
    }

    protected function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertTrue(strpos($haystack, $needle) !== false, $message ?: 'missing "' . $needle . '"');
    }

    protected function assertStatus(int $status, Response $response): void
    {
        $this->assertSame($status, $response->status(), 'status' . ($response->getHeader('Location') ? ' (Location ' . $response->getHeader('Location') . ')' : ''));
    }

    protected function assertRedirect(string $location, Response $response): void
    {
        $this->assertTrue(in_array($response->status(), [301, 302, 303], true), 'expected a redirect, got ' . $response->status());
        $this->assertSame($location, $response->getHeader('Location'), 'redirect');
    }

    protected function browser(): Browser
    {
        return new Browser($this->app);
    }

    protected function createUser(string $email, bool $verified = true, string $role = 'user'): array
    {
        return $this->app->get(AccountService::class)->register([
            'name' => ucfirst((string) strstr($email, '@', true)),
            'email' => $email,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $verified, $role);
    }

    protected function loggedIn(string $email, bool $verified = true): Browser
    {
        $this->createUser($email, $verified);
        $browser = $this->browser();
        $this->assertRedirect('/dashboard', $browser->post('/login', ['email' => $email, 'password' => self::PASSWORD]));
        return $browser;
    }

    protected function setPlan(int $workspaceId, string $code, string $status = 'active'): void
    {
        $this->app->get(Subscription::class)->save($workspaceId, [
            'plan_id' => $this->app->get(Plan::class)->findByCode($code)['id'],
            'status' => $status,
        ]);
    }

    /** Path of the last emailed link containing $segment, e.g. "/verify-email/". */
    protected function mailedPath(string $segment): string
    {
        foreach (array_reverse($this->app->mailer()->sent) as $mail) {
            if (preg_match('#https://bioz\.test(' . preg_quote($segment, '#') . '[a-f0-9]{64})#', $mail['html'], $match)) {
                return $match[1];
            }
        }
        throw new AssertionFailed('No email with a ' . $segment . ' link was sent');
    }
}
