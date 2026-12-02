<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AuditLog::class);

        $user = $request->user();
        $query = AuditLog::query()->latest('id');

        if ($user === null || ! $user->can('viewSensitive', AuditLog::class)) {
            $query->operationalOnly();
        }

        if ($request->filled('action')) {
            $query->action((string) $request->string('action'));
        }

        return AuditLogResource::collection($query->paginate(25));
    }
}
