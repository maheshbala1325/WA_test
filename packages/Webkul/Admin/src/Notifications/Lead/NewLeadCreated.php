<?php

namespace Webkul\Admin\Notifications\Lead;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Webkul\Lead\Contracts\Lead;

class NewLeadCreated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Lead $lead) {}

    /**
     * Build the mail representation of the notification.
     */
    public function build()
    {
        $subject = '🚀 New Lead Created: '.($this->lead->title ?: 'Lead #'.$this->lead->id);

        return $this
            ->subject($subject)
            ->view('admin::emails.leads.new-lead', [
                'lead' => $this->lead,
            ]);
    }
}
