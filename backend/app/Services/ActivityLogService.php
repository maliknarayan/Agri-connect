<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLogService
{
    /**
     * Record an audit trail entry. Never pass passwords or tokens in properties.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        ?User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = []
    ): ActivityLog {
        $request = app()->bound('request') ? request() : null;

        return ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent()
                ? Str::limit((string) $request->userAgent(), 500, '')
                : null,
        ]);
    }
}
