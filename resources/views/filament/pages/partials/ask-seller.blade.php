@php
    $msg = $message($l);
    $subject = \Illuminate\Support\Str::limit($l->title, 70).' (Craigslist)';
@endphp
{{-- Craigslist shows the seller's relay address only after you tap Reply (sometimes behind a captcha),
     so the app never fetches it. Paste it here and the Gmail and Mail links fill in "To". --}}
<details class="sw-ask" @if ($open) open @endif
         x-data="{ copied: false, to: @js($l->seller_email ?? ''), subject: @js($subject), body: @js($msg),
            gmail() { return 'https://mail.google.com/mail/?view=cm&fs=1&to=' + encodeURIComponent(this.to.trim()) + '&su=' + encodeURIComponent(this.subject) + '&body=' + encodeURIComponent(this.body) },
            gmailApp() { return 'googlegmail:///co?to=' + encodeURIComponent(this.to.trim()) + '&subject=' + encodeURIComponent(this.subject) + '&body=' + encodeURIComponent(this.body) },
            mail() { return 'mailto:' + encodeURIComponent(this.to.trim()) + '?subject=' + encodeURIComponent(this.subject) + '&body=' + encodeURIComponent(this.body) } }">
    <summary>{{ $label ?? 'Ask the seller' }}</summary>
    <textarea class="sw-note" rows="4" x-model="body">{{ $msg }}</textarea>
    <ol class="sw-steps">
        <li><a href="{{ $l->url }}" target="_blank" rel="noopener">Open the listing</a>, tap <strong>reply</strong>, then <strong>copy</strong> next to the email address.</li>
        <li><input type="email" class="sw-note" x-model="to" placeholder="Paste the seller's address (optional)" inputmode="email" autocomplete="off"></li>
    </ol>
    <div class="sw-ask-actions">
        <a :href="gmail()" href="https://mail.google.com/mail/?view=cm&fs=1&su={{ rawurlencode($subject) }}&body={{ rawurlencode($msg) }}" target="_blank" rel="noopener">Email in Gmail</a>
        <a :href="gmailApp()" href="googlegmail:///co?subject={{ rawurlencode($subject) }}&body={{ rawurlencode($msg) }}" class="sw-phone-only">Gmail app</a>
        <a :href="mail()" href="mailto:?subject={{ rawurlencode($subject) }}&body={{ rawurlencode($msg) }}">Mail</a>
        @if ($url = $sms($l))<a href="{{ $url }}">Text the seller</a>@endif
        <button type="button" x-on:click="navigator.clipboard.writeText(body).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Copied' : 'Copy message'">Copy message</button>
        <button type="button" wire:click="markAsked({{ $l->id }})">{{ $l->contacted_at ? 'Asked again' : 'I asked' }}</button>
    </div>
</details>
