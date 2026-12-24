<?php

declare(strict_types=1);

/**
 * Slugs that can never be used for short links or bio pages because they are
 * (or may become) application routes or are prone to impersonation.
 * Compared case-insensitively.
 */
return [
    // application routes
    'r', 'b', 'api', 'admin', 'dashboard', 'login', 'logout', 'register', 'signup', 'signin', 'sign-in', 'sign-up',
    'forgot-password', 'reset-password', 'verify-email', 'email', 'password', 'report', 'pricing', 'untuk', 'invite',
    'media', 'assets', 'static', 'public', 'storage', 'uploads', 'config', 'cron', 'database', 'core', 'coba-shortlink',
    'controllers', 'models', 'services', 'views', 'vendor', 'docs', 'tests', 'deploy', 'bin',
    'resources', 'node_modules',
    // account / product words
    'account', 'accounts', 'billing', 'checkout', 'payment', 'payments', 'invoice', 'invoices', 'settings',
    'profile', 'user', 'users', 'me', 'team', 'workspace', 'analytics', 'links', 'link', 'bio', 'qr',
    'auth', 'oauth', 'sso', 'webhook', 'webhooks', 'support', 'help', 'contact', 'about', 'terms', 'privacy',
    'legal', 'security', 'abuse', 'status', 'blog', 'news', 'home', 'index', 'search', 'explore',
    'app', 'www', 'mail', 'ftp', 'cdn', 'root', 'system', 'official', 'verify', 'verified',
    'bioz', 'biozid', 'bioz-official', 'bioz-support', 'bioz-admin',
    // files commonly requested at the web root
    'favicon.ico', 'robots.txt', 'sitemap.xml', 'manifest.json', 'ads.txt', 'humans.txt', '.well-known',
    'favicon', 'robots', 'sitemap', 'null', 'undefined', 'true', 'false',
];
