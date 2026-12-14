<?php

namespace App\Services;

use App\Models\Community;
use App\Models\DeveloperAuditLog;
use App\Models\User;

class DeveloperAuditService
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function log(
        ?User $actor,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetLabel = null,
        ?Community $community = null,
        array $details = [],
    ): DeveloperAuditLog {
        return DeveloperAuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'community_id' => $community?->id,
            'details' => $details !== [] ? $details : null,
        ]);
    }

    /**
     * Record a community moderation action only when performed via Developer sudo override.
     *
     * @param  array<string, mixed>  $details
     */
    public function logIfSudo(
        User $actor,
        Community $community,
        bool $wasRegularlyAuthorized,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetLabel = null,
        array $details = [],
    ): void {
        if (! $actor->isDeveloper() || $wasRegularlyAuthorized) {
            return;
        }

        $this->log($actor, $action, $targetType, $targetId, $targetLabel, $community, $details);
    }
}
