<?php

namespace App\Notifications;

use App\Models\WorkSection;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SectionAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public WorkSection $section) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->section->loadMissing('project');

        return [
            'event' => 'section_assigned',
            'title' => 'Added to Work Section',
            'message' => "You were added to section \"{$this->section->name}\" in \"{$this->section->project->name}\".",
            'url' => route('projects.sections.show', [$this->section->project_id, $this->section->id]),
            'project_id' => $this->section->project_id,
            'work_section_id' => $this->section->id,
        ];
    }
}
