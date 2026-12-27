<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the person who booked what is happening with their consultation. */
class BookingUpdate extends Notification
{
    public function __construct(private Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $line] = match ($this->booking->status) {
            'confirmed' => ['Your consultation is confirmed', 'Your consultation is confirmed for'],
            'cancelled' => ['Your consultation was cancelled', 'We had to cancel your consultation planned for'],
            default => ['We received your consultation request', 'We received your request and will confirm it soon. Requested time:'],
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello,')
            ->line($line.' '.$this->booking->starts_at->format('l j F Y, H:i').' (East Africa Time).')
            ->line('If this time no longer works, reply to this email or contact us through our website.');
    }
}
