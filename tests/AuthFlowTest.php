<?php

declare(strict_types=1);

namespace Bioz\Tests;

use Bioz\Models\User;
use Bioz\Models\Workspace;

final class AuthFlowTest extends TestCase
{
    private function db()
    {
        return $this->app->db();
    }

    public function testRegistrationCreatesWorkspaceAndVerificationEmail(): void
    {
        $browser = $this->browser();
        $response = $browser->post('/register', [
            'name' => 'Sari', 'email' => 'Sari@Example.com',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ]);
        $this->assertRedirect('/dashboard', $response);

        $user = $this->app->get(User::class)->findByEmail('sari@example.com');
        $this->assertTrue($user !== null, 'user stored with lower-cased email');
        $this->assertTrue(strpos($user['password_hash'], self::PASSWORD) === false, 'password is hashed');
        $this->assertTrue($user['email_verified_at'] === null, 'not verified yet');

        $workspace = $this->app->get(Workspace::class)->firstForMember((int) $user['id']);
        $this->assertSame('owner', $workspace['role']);
        $this->assertSame('free', $this->db()->value(
            'SELECT p.code FROM subscriptions s JOIN plans p ON p.id = s.plan_id WHERE s.workspace_id = ?',
            [$workspace['id']]
        ));

        $dashboard = $browser->get('/dashboard');
        $this->assertStatus(200, $dashboard);
        $this->assertContains('Verifikasi email', $dashboard->body());
        $this->assertSame('private, no-store', $dashboard->getHeader('Cache-Control'));

        $path = $this->mailedPath('/verify-email/');
        $this->assertRedirect('/dashboard', $browser->get($path));
        $this->assertTrue($this->app->get(User::class)->find((int) $user['id'])['email_verified_at'] !== null, 'verified');
        $browser->get($path);
        $this->assertContains('tidak valid', (string) $browser->flash('error'));
    }

    public function testRegistrationValidationAndHoneypot(): void
    {
        $this->createUser('budi@example.com');
        $browser = $this->browser();

        $response = $browser->post('/register', [
            'name' => 'Budi 2', 'email' => 'BUDI@example.com',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ], ['referer' => 'https://bioz.test/register']);
        $this->assertRedirect('/register', $response);
        $this->assertContains('sudah terdaftar', $browser->flash('_errors')['email'][0]);
        $this->assertTrue(!isset($browser->flash('_old')['password']), 'passwords are never flashed back');

        $browser->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'short', 'password_confirmation' => 'short']);
        $this->assertTrue(isset($browser->flash('_errors')['password']), 'short password rejected');

        $browser->post('/register', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'website' => 'http://spam.example',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ]);
        $this->assertSame(1, (int) $this->db()->value('SELECT COUNT(*) FROM users'));
    }

    public function testFormsRequireCsrfToken(): void
    {
        $this->createUser('a@example.com');
        $browser = $this->browser();
        $response = $browser->post('/login', ['email' => 'a@example.com', 'password' => self::PASSWORD], [], false);
        $this->assertStatus(419, $response);
        $browser->token();
        $response = $browser->post('/login', ['_token' => 'forged', 'email' => 'a@example.com', 'password' => self::PASSWORD], [], false);
        $this->assertStatus(419, $response);
    }

    public function testLoginAndLogoutManageSessionRecords(): void
    {
        $browser = $this->loggedIn('a@example.com');
        $this->assertStatus(200, $browser->get('/dashboard'));
        $this->assertRedirect('/dashboard', $browser->get('/login'));

        $this->assertRedirect('/login', $browser->post('/logout'));
        $this->assertSame(0, (int) $this->db()->value('SELECT COUNT(*) FROM user_sessions WHERE revoked_at IS NULL'));
        $this->assertRedirect('/login', $browser->get('/dashboard'));
        // After logging in again the user returns to the page they asked for.
        $this->assertRedirect('/dashboard', $browser->post('/login', ['email' => 'a@example.com', 'password' => self::PASSWORD]));
    }

    public function testRepeatedWrongPasswordsAreRateLimited(): void
    {
        $this->createUser('a@example.com');
        $browser = $this->browser();
        for ($i = 0; $i < 5; $i++) {
            $this->assertStatus(303, $browser->post('/login', ['email' => 'a@example.com', 'password' => 'salah-sekali']));
        }
        $response = $browser->post('/login', ['email' => 'a@example.com', 'password' => self::PASSWORD]);
        $this->assertStatus(429, $response);
        $this->assertTrue((int) $response->getHeader('Retry-After') > 0, 'Retry-After header');
    }

    public function testSuspendedUserCannotSignIn(): void
    {
        $user = $this->createUser('a@example.com');
        $browser = $this->loggedIn('b@example.com');
        $this->app->get(User::class)->updateById((int) $user['id'], ['status' => 'suspended']);
        $anonymous = $this->browser();
        $anonymous->post('/login', ['email' => 'a@example.com', 'password' => self::PASSWORD]);
        $this->assertContains('salah', (string) $anonymous->flash('error'));

        // An existing session stops working as soon as the account is suspended.
        $this->app->get(User::class)->updateById((int) $this->app->get(User::class)->findByEmail('b@example.com')['id'], ['status' => 'suspended']);
        $this->assertRedirect('/login', $browser->get('/dashboard'));
    }

    public function testPasswordResetIsSingleUseAndSignsOutDevices(): void
    {
        $oldDevice = $this->loggedIn('a@example.com');
        $browser = $this->browser();
        $this->assertRedirect('/forgot-password', $browser->post('/forgot-password', ['email' => 'a@example.com']));
        $path = $this->mailedPath('/reset-password/');

        $form = $browser->get($path);
        $this->assertStatus(200, $form);
        $this->assertSame('same-origin', $form->getHeader('Referrer-Policy'));
        // Validation errors keep the user on the form, with or without Referer.
        $this->assertRedirect($path, $browser->post($path, ['password' => 'pendek', 'password_confirmation' => 'pendek']));

        $new = ['password' => 'password-baru-9', 'password_confirmation' => 'password-baru-9'];
        $this->assertRedirect('/login', $browser->post($path, $new));
        $this->assertRedirect('/login', $oldDevice->get('/dashboard'));

        $again = $this->browser();
        $this->assertRedirect('/forgot-password', $again->post($path, $new));
        $again->post('/login', ['email' => 'a@example.com', 'password' => self::PASSWORD]);
        $this->assertContains('salah', (string) $again->flash('error'));
        $this->assertRedirect('/dashboard', $again->post('/login', ['email' => 'a@example.com', 'password' => 'password-baru-9']));
    }

    public function testExpiredAndUnknownResetRequests(): void
    {
        $this->createUser('a@example.com');
        $browser = $this->browser();
        $browser->post('/forgot-password', ['email' => 'a@example.com']);
        $path = $this->mailedPath('/reset-password/');
        $this->db()->run('UPDATE user_tokens SET expires_at = ?', [now_utc(-60)]);
        $this->assertRedirect('/forgot-password', $browser->post($path, ['password' => 'password-baru-9', 'password_confirmation' => 'password-baru-9']));

        $sent = count($this->app->mailer()->sent);
        $this->assertRedirect('/forgot-password', $browser->post('/forgot-password', ['email' => 'nobody@example.com']));
        $this->assertContains('Jika email terdaftar', (string) $browser->flash('success'));
        $this->assertSame($sent, count($this->app->mailer()->sent));
    }

    public function testResetLinkUsesConfiguredUrlNotHostHeader(): void
    {
        $this->createUser('a@example.com');
        $browser = $this->browser();
        $browser->post('/forgot-password', ['email' => 'a@example.com'], ['host' => 'evil.example']);
        $this->assertContains('https://bioz.test/reset-password/', end($this->app->mailer()->sent)['html']);
    }

    public function testDeviceListAndRevocationAreScopedToTheOwner(): void
    {
        $alice = $this->loggedIn('alice@example.com');
        $bob = $this->loggedIn('bob@example.com');
        $bobSession = (int) $this->db()->value(
            'SELECT s.id FROM user_sessions s JOIN users u ON u.id = s.user_id WHERE u.email = ?',
            ['bob@example.com']
        );

        $page = $alice->get('/dashboard/settings');
        $this->assertStatus(200, $page);
        $this->assertContains('Perangkat ini', $page->body());
        $this->assertStatus(404, $alice->post('/dashboard/settings/sessions/' . $bobSession . '/revoke'));
        $this->assertStatus(200, $bob->get('/dashboard'));

        // A second device of the same user can be revoked.
        $second = $this->browser();
        $second->post('/login', ['email' => 'alice@example.com', 'password' => self::PASSWORD]);
        $alice->post('/dashboard/settings/sessions/revoke-others');
        $this->assertRedirect('/login', $second->get('/dashboard'));
        $this->assertStatus(200, $alice->get('/dashboard'));

        // One specific device can be revoked too.
        $third = $this->browser();
        $third->post('/login', ['email' => 'alice@example.com', 'password' => self::PASSWORD]);
        $thirdId = (int) $this->db()->value('SELECT MAX(id) FROM user_sessions');
        $this->assertRedirect('/dashboard/settings', $alice->post('/dashboard/settings/sessions/' . $thirdId . '/revoke'));
        $this->assertRedirect('/login', $third->get('/dashboard'));
        $this->assertStatus(200, $alice->get('/dashboard'));
    }

    public function testCannotSwitchIntoAnotherTenant(): void
    {
        $other = $this->createUser('victim@example.com');
        $foreign = $this->app->get(Workspace::class)->firstForMember((int) $other['id']);
        $browser = $this->loggedIn('attacker@example.com');
        $this->assertStatus(404, $browser->post('/dashboard/workspace/switch', ['workspace_id' => (string) $foreign['id']]));
        $this->assertTrue(strpos($browser->get('/dashboard')->body(), 'Victim') === false, 'own workspace only');
    }

    public function testProfileAndPasswordChanges(): void
    {
        $this->createUser('taken@example.com');
        $browser = $this->loggedIn('a@example.com');

        $browser->post('/dashboard/settings/profile', ['name' => 'Baru', 'email' => 'taken@example.com', 'current_password' => self::PASSWORD]);
        $this->assertContains('dipakai', (string) $browser->flash('error'));
        $browser->post('/dashboard/settings/profile', ['name' => 'Baru', 'email' => 'new@example.com']);
        $this->assertContains('password saat ini', (string) $browser->flash('error'));
        $browser->post('/dashboard/settings/profile', ['name' => 'Baru', 'email' => 'new@example.com', 'current_password' => self::PASSWORD]);
        $user = $this->app->get(User::class)->findByEmail('new@example.com');
        $this->assertSame('Baru', $user['name']);
        $this->assertTrue($user['email_verified_at'] === null, 'new email must be verified again');
        $this->mailedPath('/verify-email/');

        $browser->post('/dashboard/settings/password', ['current_password' => 'keliru', 'password' => 'kata-sandi-2', 'password_confirmation' => 'kata-sandi-2']);
        $this->assertContains('salah', (string) $browser->flash('error'));
        $browser->post('/dashboard/settings/password', ['current_password' => self::PASSWORD, 'password' => 'kata-sandi-2', 'password_confirmation' => 'kata-sandi-2']);
        $this->assertStatus(200, $browser->get('/dashboard'));
        $fresh = $this->browser();
        $this->assertRedirect('/dashboard', $fresh->post('/login', ['email' => 'new@example.com', 'password' => 'kata-sandi-2']));
    }
}
