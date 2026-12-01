<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class FlightDateChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string  $passengerName,
        private readonly string  $airlineName,
        private readonly string  $flightNumber,
        private readonly string  $origin,
        private readonly string  $destination,
        private readonly string  $oldDate,
        private readonly string  $newDate,
        private readonly ?string $departureTime  = null,
        private readonly ?string $pnr            = null,
        private readonly ?string $ticketNumber   = null,
        private readonly ?string $passportNumber = null,
        private readonly ?string $issueDate      = null,
        private readonly ?string $arrivalDate    = null,
        private readonly ?string $arrivalTime    = null,
        private readonly ?array  $transits       = null,
        private readonly ?string $reservationPnr = null,
        private readonly array   $passengers      = [],
        private readonly ?string $attachmentPath  = null,
        private readonly ?array  $attachmentPaths = null,
        private readonly array   $itinerary       = [],
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Flight Date Changed – {$this->flightNumber} | {$this->airlineName}")
            ->view('emails.notifications.flight_date_changed', [
                'passengerName'  => $this->passengerName,
                'airlineName'    => $this->airlineName,
                'flightNumber'   => $this->flightNumber,
                'origin'         => $this->origin,
                'destination'    => $this->destination,
                'oldDate'        => $this->oldDate,
                'newDate'        => $this->newDate,
                'departureTime'  => $this->departureTime,
                'pnr'            => $this->pnr,
                'ticketNumber'   => $this->ticketNumber,
                'passportNumber' => $this->passportNumber,
                'issueDate'      => $this->issueDate,
                'arrivalDate'    => $this->arrivalDate,
                'arrivalTime'    => $this->arrivalTime,
                'transits'       => $this->transits,
                'itinerary'      => $this->itinerary,
                'reservationPnr' => $this->reservationPnr,
                'passengers'     => $this->passengers,
            ]);

        $attachmentPaths = array_values(array_filter(array_unique([
            ...(isset($this->attachmentPaths) ? ($this->attachmentPaths ?? []) : []),
            isset($this->attachmentPath) ? $this->attachmentPath : null,
        ])));

        foreach ($attachmentPaths as $attachmentPath) {
            if (! Storage::disk('public')->exists($attachmentPath)) {
                continue;
            }

            $mail->attach(Storage::disk('public')->path($attachmentPath), [
                'as' => basename($attachmentPath),
            ]);
        }

        return $mail;
    }
}
