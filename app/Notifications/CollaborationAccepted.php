<?php

namespace App\Notifications;

use App\Models\CollaborationRequest;
use App\Models\User;

class CollaborationAccepted extends PlatformNotification
{
    public function __construct(public CollaborationRequest $request) {}

    public function preference(): string
    {
        return 'collaboration';
    }

    public function icon(): string
    {
        return 'badge-check';
    }

    public function title(): string
    {
        return 'Collaboration accepted';
    }

    public function body(): string
    {
        return 'You are now part of the '.$this->request->project->title.' team.';
    }

    public function url(): string
    {
        return route('projects.show', $this->request->project);
    }

    public function actor(): ?User
    {
        return $this->request->project->owner;
    }
}
