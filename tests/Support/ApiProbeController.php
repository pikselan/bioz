<?php

declare(strict_types=1);

namespace Bioz\Tests\Support;

use Bioz\Controllers\Controller;
use Bioz\Core\Request;
use Bioz\Core\Response;

/** Test-only endpoint behind the "api" middleware. */
final class ApiProbeController extends Controller
{
    public function show(Request $request): Response
    {
        return Response::json(['email' => $this->user()['email'], 'workspace_id' => $this->workspaceId()]);
    }
}
