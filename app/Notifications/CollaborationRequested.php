<?php

namespace App\Notifications;

use App\Models\CollaborationRequest;
use App\Models\User;

class CollaborationRequested extends PlatformNotification
{
    public function __construct(public CollaborationRequest $request) {}

    public function preference(): string
    {
        return 'collaboration';
    }

    public function icon(): string
    {
        return 'handshake';
    }

    public function title(): string
    {
        return 'New collaboration request';
    }

    public function body(): string
    {
        return $this->request->user->name.' wants to join '.$this->request->project->title.'.';
    }

    public function url(): string
    {
        return route('projects.manage', $this->request->project);
    }

    public function actor(): ?User
    {
        return $this->request->user;
    }
}
