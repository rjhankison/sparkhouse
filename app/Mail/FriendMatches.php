<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** A friend's matches: the first email after setup ("welcome"), then a daily roundup of new strong ones. */
class FriendMatches extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public Collection $matches, public bool $welcome) {}

    public function envelope(): Envelope
    {
        $n = $this->matches->count();

        return new Envelope(from: new \Illuminate\Mail\Mailables\Address((string) config('mail.from.address'), 'Upthrift'), subject: $this->welcome
            ? ($n ? "Your first {$n} ".($n === 1 ? 'match is' : 'matches are').' ready to swipe' : 'Upthrift is searching for you')
            : "{$n} new ".($n === 1 ? 'match' : 'matches').' to swipe');
    }

    public function content(): Content
    {
        $base = rtrim(config('sparkhouse.public_url'), '/');

        return new Content(view: 'mail.friend-matches', with: [
            'swipeUrl' => $base.'/swipe?brand=upthrift',
            // Each match opens on its own card in Swipe (after signing in, if needed).
            'matchUrl' => fn ($m) => $base.'/swipe?m='.$m->id.'&brand=upthrift',
            // Opens the contact-the-seller sheet for that match (and keeps it).
            'contactUrl' => fn ($m) => $base.'/swipe?contact='.$m->id.'&brand=upthrift',
            'smsUrl' => fn ($m) => app(\App\Services\SellerMessage::class)->smsUrl($m),
            'styleUrl' => $base.'/my-style?brand=upthrift',
        ]);
    }
}
