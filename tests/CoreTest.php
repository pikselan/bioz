<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Core\Env;
use Bioz\Core\HttpException;
use Bioz\Core\Migrator;
use Bioz\Core\Request;
use Bioz\Core\Router;
use Bioz\Core\Validator;

final class CoreTest extends TestCase
{
    public function testDatesUseIndonesianMonthNames(): void
    {
        $this->assertSame('22 Des 2026 10:00', format_datetime('2026-12-22 03:00:00'));
        $this->assertSame('01 Mei 2027', format_datetime('2027-05-01 00:00:00', 'd M Y'));
        $this->assertSame('2026-12-22', format_datetime('2026-12-22 03:00:00', 'Y-m-d'));
    }

    public function testRouterParamsAndMethodErrors(): void
    {
        $router = new Router();
        $router->get('/x/{id:\d+}', [self::class, 'noop']);
        $router->get('/s/{slug:[A-Za-z0-9_-]{3,8}}', [self::class, 'noop']);

        $this->assertSame(['id' => '42'], $router->match('GET', '/x/42')['params']);
        $this->assertSame(['slug' => 'abc'], $router->match('HEAD', '/s/abc')['params']);
        foreach ([['GET', '/x/abc', 404], ['GET', '/s/ab', 404], ['POST', '/x/42', 405]] as $case) {
            try {
                $router->match($case[0], $case[1]);
                $this->assertTrue(false, $case[1] . ' should not match');
            } catch (HttpException $exception) {
                $this->assertSame($case[2], $exception->status());
            }
        }
    }

    public function testValidatorRules(): void
    {
        $validator = Validator::make(
            ['email' => ' a@b.id ', 'password' => '  secret  ', 'password_confirmation' => 'x', 'age' => ''],
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'raw', ['min', 8], 'confirmed'],
                'age' => ['integer'],
                'name' => ['required'],
            ]
        );
        $this->assertSame(['password', 'name'], array_keys($validator->errors()));
        $this->assertContains('tidak cocok', $validator->errors()['password'][0]);
    }

    public function testForwardedHeadersOnlyFromTrustedProxies(): void
    {
        $request = new Request('GET', '/', ['server' => [
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 198.51.100.7, 10.0.0.9',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]]);
        $this->assertSame('10.0.0.5', $request->ip());
        $this->assertSame(false, $request->isSecure());

        $request->setTrustedProxies(['10.0.0.0/8']);
        $this->assertSame('198.51.100.7', $request->ip());
        $this->assertSame(true, $request->isSecure());
    }

    public function testSqlSplitterIgnoresSemicolonsInStringsAndComments(): void
    {
        $statements = Migrator::splitStatements("-- a; b\nSELECT 'x;y', \"z;\"; /* ; */ SELECT `a;b`;\n# c;\n");
        $this->assertSame(2, count($statements));
        $this->assertContains("'x;y'", $statements[0]);
        $this->assertContains('`a;b`', $statements[1]);
    }

    public function testSchemaSqlMatchesMigrations(): void
    {
        $db = $this->app->db();
        Harness::dropAllTables($db);
        foreach (Migrator::splitStatements((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql')) as $statement) {
            $db->pdo()->exec($statement);
        }
        // schema.sql already records every migration, so nothing is left to apply.
        $this->assertSame([], Harness::migrate($db));
        $this->assertSame(['free', 'premium', 'starter'], array_column($db->all('SELECT code FROM plans ORDER BY code'), 'code'));
    }

    public function testPublicPagesRenderWithSecurityHeaders(): void
    {
        $browser = $this->browser();
        foreach (['/' => 'Buat akun gratis', '/pricing' => 'Harga', '/login' => 'Masuk ke Bioz', '/register' => 'Buat akun', '/forgot-password' => 'Lupa password'] as $path => $text) {
            $response = $browser->get($path);
            $this->assertStatus(200, $response);
            $this->assertContains($text, $response->body(), $path);
            $this->assertContains("script-src 'self'", (string) $response->getHeader('Content-Security-Policy'));
            $this->assertSame('nosniff', $response->getHeader('X-Content-Type-Options'));
            $this->assertSame('SAMEORIGIN', $response->getHeader('X-Frame-Options'));
            $this->assertTrue($response->getHeader('Strict-Transport-Security') !== null, 'HSTS on HTTPS');
        }
    }

    public function testNotFoundIsHtmlForPagesAndJsonForApi(): void
    {
        $html = $this->browser()->get('/does/not/exist');
        $this->assertStatus(404, $html);
        $this->assertContains('Halaman tidak ditemukan', $html->body());

        $api = $this->browser()->get('/api/v1/nope');
        $this->assertStatus(404, $api);
        $this->assertSame('not_found', json_decode($api->body(), true)['code']);
    }

    public function testProductionWithoutAppUrlDoesNotTrustTheHostHeader(): void
    {
        Env::reset();
        Env::set('APP_ENV', 'production');
        $factory = require dirname(__DIR__) . '/config/config.php';
        $config = $factory(dirname(__DIR__));
        Env::reset();
        if (getenv('APP_URL') === false) {
            $this->assertSame('https://bioz.my.id', $config['app']['url']);
        }
    }

    public function noop(): void
    {
    }
}
