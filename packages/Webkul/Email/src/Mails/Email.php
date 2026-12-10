<?php

namespace Webkul\Email\Mails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Mime\Email as MimeEmail;
use Webkul\Email\Repositories\AttachmentRepository;

class Email extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new email instance.
     *
     * @return void
     */
    public function __construct(public $email) {}

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $from = $this->email->from;

        if (is_array($from)) {
            $cleanedFrom = [];
            foreach ($from as $item) {
                if (is_string($item)) {
                    $cleanedFrom[] = $item;
                } elseif (is_array($item)) {
                    $addr = $item['value'] ?? ($item['email'] ?? ($item['address'] ?? null));
                    if ($addr) {
                        $name = $item['name'] ?? null;
                        $cleanedFrom[] = $name ? ['address' => $addr, 'name' => $name] : $addr;
                    }
                }
            }
            if (! empty($cleanedFrom)) {
                $from = count($cleanedFrom) === 1 ? $cleanedFrom[0] : $cleanedFrom;
            }
        }

        if (empty($from)) {
            $from = config('mail.from.address');
        }

        $replyTo = is_array($from) && isset($from['address']) ? $from['address'] : $from;

        if (config('mail.receiver_driver') === 'sendgrid' && config('mail.domain') && config('mail.domain') !== 'webkul.com') {
            $replyTo = $this->email->parent_id ? $this->email->parent->unique_id : $this->email->unique_id;
        }

        $this->from($from)
            ->to($this->email->reply_to)
            ->replyTo($replyTo)
            ->cc($this->email->cc ?? [])
            ->bcc($this->email->bcc ?? [])
            ->subject($this->email->parent_id ? $this->email->parent->subject : $this->email->subject)
            ->html($this->email->reply);

        $this->withSymfonyMessage(function (MimeEmail $message) {
            $message->getHeaders()->addIdHeader('Message-ID', $this->email->message_id);

            $message->getHeaders()->addTextHeader('References', $this->email->parent_id
                ? implode(' ', $this->email->parent->reference_ids)
                : implode(' ', $this->email->reference_ids)
            );
        });

        foreach ($this->email->attachments as $attachment) {
            $this->attachFromStorageDisk(
                AttachmentRepository::resolveDisk($attachment->path),
                $attachment->path,
                $attachment->name
            );
        }

        return $this;
    }
}
