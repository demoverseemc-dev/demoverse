<?php

namespace App\Notifications;

use App\Models\CollaborationRequest;
use App\Models\User;

class CollaborationDeclined extends PlatformNotification
{
    public function __construct(public CollaborationRequest $request) {}

    public function preference(): string
    {
        return 'collaboration';
    }

    public function icon(): string
    {
        return 'circle-x';
    }

    public function title(): string
    {
        return 'Collaboration request declined';
    }

    public function body(): string
    {
        return 'Your request to join '.$this->request->project->title.' was declined.';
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
