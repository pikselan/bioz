<?php

declare(strict_types=1);

namespace Bioz\Controllers;

use Bioz\Core\Request;
use Bioz\Core\Response;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $workspace = $this->workspace();

        return $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'section' => 'dashboard',
            'workspace' => $workspace,
        ]);
    }
}
