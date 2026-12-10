<?php

namespace Webkul\Admin\Notifications\Lead;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Webkul\Lead\Contracts\Lead;
use Webkul\User\Contracts\User;

class LeadAssigned extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Lead $lead,
        public ?User $assignedBy = null
    ) {}

    /**
     * Build the mail representation of the notification.
     */
    public function build()
    {
        $subject = '📋 New Lead Assigned to You: '.($this->lead->title ?: 'Lead #'.$this->lead->id);

        return $this
            ->subject($subject)
            ->view('admin::emails.leads.assigned-lead', [
                'lead' => $this->lead,
                'assignedBy' => $this->assignedBy,
                'agent' => $this->lead->user,
            ]);
    }
}
