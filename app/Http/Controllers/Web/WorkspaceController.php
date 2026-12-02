<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    /** @var list<string> */
    private const VALID_TABS = [
        'dashboard',
        'program',
        'renja',
        'jadwal',
        'notulen',
        'pleno',
        'users',
        'tautan',
    ];

    public function index(Request $request): Response
    {
        $requestedTab = (string) $request->query('tab', 'dashboard');
        $activeTab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'dashboard';

        $user = $request->user();
        if ($activeTab === 'users' && ($user === null || $user->role === UserRole::User)) {
            $activeTab = 'dashboard';
        }

        $rawTa = $request->query('ta');
        $initialTahun = is_numeric($rawTa) ? (int) $rawTa : null;

        return Inertia::render('Workspace/Index', [
            'initialTab' => $activeTab,
            'initialTahun' => $initialTahun,
        ]);
    }
}
