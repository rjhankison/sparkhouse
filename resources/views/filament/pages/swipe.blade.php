<x-filament-panels::page>
    <div class="sw-wrap">
        <div class="sw-tabs" role="tablist">
            <button type="button" role="tab" wire:click="showTab('swipe')" class="{{ $tab === 'swipe' ? 'on' : '' }}" aria-selected="{{ $tab === 'swipe' ? 'true' : 'false' }}">To swipe <span>{{ $left }}</span></button>
            <button type="button" role="tab" wire:click="showTab('later')" class="{{ $tab === 'later' ? 'on' : '' }}" aria-selected="{{ $tab === 'later' ? 'true' : 'false' }}">Later <span>{{ $later->count() }}</span></button>
        </div>
        <div class="sw-top">
            <span class="sw-left">@if ($tab === 'later') Waiting on the seller @else {{ $left }} {{ \Illuminate\Support\Str::plural('match', $left) }} to go @endif</span>
            @if ($tab === 'swipe' && count($items) > 1)
                <select wire:model.live="itemId" class="sw-select" aria-label="Looking for">
                    <option value="">Everything</option>
                    @foreach ($items as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            @endif
            @if ($lastId && ! $askFor)
                <button type="button" wire:click="undo" class="sw-undo">Undo</button>
            @endif
        </div>

        @if ($contact)
            {{-- Right after a keep: message the seller in as few taps as possible. Text first, then email, then
                 Craigslist's own chat. Craigslist hides the seller's number and relay email behind Reply (and
                 sometimes a captcha), so the app never fetches them: Rich copies one there and pastes it here once. --}}
            @php
                $msg = $message($contact);
                $where = $site($contact);
                $ph = $phone($contact);
                $subj = $subject($contact);
            @endphp
            <div class="sw-sheet" wire:key="contact-{{ $contact->id }}"
                 x-data="{ body: @js($msg), copied: false, pasting: false, typed: '', manual: false,
                    copy() { const t = this.body; const done = () => { this.copied = true; setTimeout(() => this.copied = false, 2500) };
                        if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(t).then(done).catch(() => this.fallback(t, done)) } this.fallback(t, done) },
                    fallback(t, done) { const a = document.createElement('textarea'); a.value = t; document.body.appendChild(a); a.select(); try { document.execCommand('copy'); done() } catch (e) {} a.remove() },
                    copyAndOpen(url) { this.copy(); window.open(url, '_blank', 'noopener') },
                    paste() { if (! (navigator.clipboard && navigator.clipboard.readText)) { this.manual = true; return }
                        this.pasting = true; navigator.clipboard.readText().then(t => $wire.saveSellerContact({{ $contact->id }}, t)).catch(() => this.manual = true).finally(() => this.pasting = false) },
                    save() { if (this.typed.trim()) { $wire.saveSellerContact({{ $contact->id }}, this.typed); this.typed = ''; this.manual = false } },
                    smsHref(n) { return 'sms:' + n + '&body=' + encodeURIComponent(this.body) },
                    mailHref(to) { return 'mailto:' + to + '?subject=' + encodeURIComponent(@js($subj)) + '&body=' + encodeURIComponent(this.body) },
                    gmailHref(to) { return 'https://mail.google.com/mail/?view=cm&fs=1&to=' + encodeURIComponent(to) + '&su=' + encodeURIComponent(@js($subj)) + '&body=' + encodeURIComponent(this.body) } }">
                <div class="sw-sheet-head">
                    @if ($contact->image_url)<img src="{{ $contact->image_url }}" alt="">@endif
                    <div>
                        <p class="sw-kicker">Kept · {{ $contact->priceLabel() }}{{ $contact->location ? ' · '.$contact->location : '' }}</p>
                        <p class="sw-sheet-title">{{ $contact->title }}</p>
                    </div>
                </div>
                <p class="sw-q">Message the seller?</p>
                <textarea class="sw-note" rows="5" x-model="body" aria-label="Message to the seller">{{ $msg }}</textarea>
                <div class="sw-contact">
                    @if ($ph)
                        <a class="sw-cbtn primary" :href="smsHref(@js($ph))" href="{{ $sms($contact) }}" x-on:click="copy()">
                            <x-filament::icon icon="heroicon-m-chat-bubble-left-right" class="h-5 w-5" /> Text {{ \App\Services\SellerMessage::prettyPhone($ph) }}
                        </a>
                    @endif
                    @if ($contact->seller_email)
                        <a class="sw-cbtn {{ $ph ? '' : 'primary' }}" :href="mailHref(@js($contact->seller_email))" href="{{ $mailto($contact) }}" x-on:click="copy()">
                            <x-filament::icon icon="heroicon-m-envelope" class="h-5 w-5" /> Email the seller
                        </a>
                        <a class="sw-cbtn" :href="gmailHref(@js($contact->seller_email))" target="_blank" rel="noopener">
                            <x-filament::icon icon="heroicon-m-envelope-open" class="h-5 w-5" /> Email in Gmail
                        </a>
                    @endif
                    @if (! $ph || ! $contact->seller_email)
                        <div class="sw-getcontact">
                            @if (! $ph && ! $contact->seller_email)
                                <p class="sw-q" style="margin:0">Get their number (or email)</p>
                            @endif
                            <ol class="sw-steps">
                                @if ($contact->url && $where)
                                    <li><a href="{{ $contact->url }}" target="_blank" rel="noopener" x-on:click="copy()">Open it on {{ $where }}</a>, tap <strong>reply</strong>, then <strong>copy</strong> next to {{ $ph ? 'the email' : 'text (or email)' }}.</li>
                                @endif
                                <li>Come back and
                                    <button type="button" class="sw-linkbtn" x-on:click="paste()" :disabled="pasting">paste it here</button>.
                                    <span x-show="manual" x-cloak class="sw-pasterow">
                                        <input type="text" class="sw-note" x-model="typed" x-on:keydown.enter.prevent="save()" placeholder="(608) 555-1234 or …@sale.craigslist.org" autocomplete="off" aria-label="Seller's number or email">
                                        <button type="button" class="sw-linkbtn" x-on:click="save()">Save</button>
                                    </span>
                                    <button type="button" class="sw-linkbtn muted" x-show="! manual" x-on:click="manual = true">or type it</button>
                                </li>
                            </ol>
                        </div>
                    @endif
                    @if ($where && $contact->url)
                        <button type="button" class="sw-cbtn {{ ($ph || $contact->seller_email) ? '' : 'primary' }}" x-on:click="copyAndOpen(@js($contact->url))">
                            <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-5 w-5" /> Copy message &amp; chat on {{ $where }}
                        </button>
                    @endif
                    <button type="button" class="sw-cbtn" x-on:click="copy()"><x-filament::icon icon="heroicon-m-clipboard" class="h-5 w-5" /> <span x-text="copied ? 'Copied' : 'Copy message'">Copy message</span></button>
                </div>
                <p class="sw-hint" style="text-align:left" x-show="copied" x-cloak>The message is copied too, in case you need to paste it.</p>
                @if ($contact->seller_phone || $contact->seller_email)
                    <p class="sw-meta">
                        Saved from {{ $where ?? 'the listing' }}:
                        @if ($contact->seller_phone){{ \App\Services\SellerMessage::prettyPhone($contact->seller_phone) }} <button type="button" class="sw-linkbtn muted" wire:click="forgetSellerContact({{ $contact->id }}, 'seller_phone')">remove</button>@endif
                        @if ($contact->seller_email){{ $contact->seller_email }} <button type="button" class="sw-linkbtn muted" wire:click="forgetSellerContact({{ $contact->id }}, 'seller_email')">remove</button>@endif
                    </p>
                @endif
                <div class="sw-sheet-actions">
                    <button type="button" class="sw-undo" wire:click="closeContact">Not now</button>
                    <x-filament::button size="sm" wire:click="contacted({{ $contact->id }})" icon="heroicon-m-check">I messaged them</x-filament::button>
                </div>
            </div>
        @elseif ($askFor && $card)
            {{-- Why not? --}}
            <div class="sw-sheet" wire:key="ask-{{ $card->id }}">
                <div class="sw-sheet-head">
                    @if ($card->image_url)<img src="{{ $card->image_url }}" alt="" referrerpolicy="no-referrer">@endif
                    <div>
                        <p class="sw-kicker">Passed on</p>
                        <p class="sw-sheet-title">{{ $card->title }}</p>
                    </div>
                </div>
                <p class="sw-q">What didn't you like? Pick any that fit.</p>
                <div class="sw-chips">
                    @foreach ($reasonOptions as $key => $label)
                        <button type="button" wire:click="toggleReason('{{ $key }}')"
                                class="sw-chip {{ in_array($key, $reasons, true) ? 'on' : '' }}"
                                aria-pressed="{{ in_array($key, $reasons, true) ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <textarea wire:model="note" rows="2" class="sw-note" placeholder="Anything else? (optional)"></textarea>
                <div class="sw-sheet-actions">
                    <button type="button" wire:click="undo" class="sw-btn ghost">Undo</button>
                    <button type="button" wire:click="saveFeedback" class="sw-btn primary">{{ $reasons || $note ? 'Save and next' : 'Skip' }}</button>
                </div>
            </div>
        @elseif ($tab === 'later')
            @forelse ($later as $l)
                <div class="sw-row" wire:key="later-{{ $l->id }}">
                    <a href="{{ $l->url }}" target="_blank" rel="noopener" class="sw-row-photo">
                        @if ($l->image_url)<img src="{{ $l->image_url }}" alt="" referrerpolicy="no-referrer" loading="lazy">@else<span>No photo</span>@endif
                    </a>
                    <div class="sw-row-body">
                        <p class="sw-sheet-title">{{ $l->title }}</p>
                        <p class="sw-meta">{{ $l->priceLabel() }} · @if ($l->suggested_room)<a class="underline" href="{{ \App\Support\PlanRooms::url($l->suggested_room) }}">{{ $l->suggested_room }}</a>@else{{ $l->wishlistItem?->name }}@endif@if ($l->style_score !== null) · style {{ $l->style_score }}/10 @endif</p>
                        <p class="sw-meta">{{ $l->contacted_at ? 'Asked '.$l->contacted_at->diffForHumans() : 'Not asked yet' }}</p>
                        @include('filament.pages.partials.ask-seller', ['l' => $l, 'open' => ! $l->contacted_at])
                        <div class="sw-row-actions">
                            <button type="button" class="sw-btn ghost danger" wire:click="decline({{ $l->id }})">Pass</button>
                            <button type="button" class="sw-btn primary" wire:click="keep({{ $l->id }})">Keep</button>
                        </div>
                    </div>
                </div>
            @empty
                <x-filament::section><p class="sw-done">Nothing parked. Tap the clock on a card when you need a photo, size or weight limit before deciding.</p></x-filament::section>
            @endforelse
        @elseif ($card)
            @php
                $fit = $card->fit ?? null;
                $fitClass = match ($fit['status'] ?? null) { 'fits' => 'ok', 'tight' => 'warn', 'too_big' => 'bad', default => 'muted' };
            @endphp
            <div class="sw-card" wire:key="card-{{ $card->id }}" wire:loading.class="sw-busy sh-shimmer" wire:target="keep, decline, later, undo"
                 x-data="{ dx: 0, x0: null, gone: 0,
                    typing(e) { return ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) },
                    down(e) { if (e.target.closest('a, button, details, textarea, input, select')) return; this.x0 = e.clientX; e.currentTarget.setPointerCapture?.(e.pointerId) },
                    move(e) { if (this.x0 !== null) this.dx = e.clientX - this.x0 },
                    up() { if (this.x0 === null) return; this.x0 = null;
                        if (this.dx > 110) this.go(1); else if (this.dx < -110) this.go(-1); else this.dx = 0 },
                    go(d) { this.gone = d; this.dx = d * 600; setTimeout(() => d > 0 ? $wire.keep({{ $card->id }}) : $wire.decline({{ $card->id }}), 180) } }"
                 x-on:keydown.window.arrow-right="typing($event) || go(1)" x-on:keydown.window.arrow-left="typing($event) || go(-1)" x-on:keydown.window.arrow-down="typing($event) || $wire.later({{ $card->id }})"
                 :style="`transform: translateX(${dx}px) rotate(${dx / 25}deg); transition: ${x0 === null ? 'transform .2s ease-out' : 'none'}`">
                @php($pics = $card->gallery())
                {{-- Photos scroll sideways on their own; swiping the card body keeps or passes. --}}
                <div class="sw-photo" x-data="{ i: 0, n: {{ count($pics) }},
                        go2(k) { const el = $refs.strip; el.scrollTo({ left: k * el.clientWidth, behavior: 'smooth' }) } }">
                    @if ($pics)
                        <div class="sw-strip" x-ref="strip" x-on:scroll.debounce.50ms="i = Math.round($el.scrollLeft / $el.clientWidth)">
                            @foreach ($pics as $k => $src)
                                <img src="{{ $src }}" alt="{{ $card->title }}, photo {{ $k + 1 }}" referrerpolicy="no-referrer" draggable="false" @if ($k > 0) loading="lazy" @endif>
                            @endforeach
                        </div>
                        @if (count($pics) > 1)
                            <span class="sw-count" x-text="`${i + 1} / ${n}`">1 / {{ count($pics) }}</span>
                            <button type="button" class="sw-nav prev" x-show="i > 0" x-on:click="go2(i - 1)" aria-label="Previous photo">‹</button>
                            <button type="button" class="sw-nav next" x-show="i < n - 1" x-on:click="go2(i + 1)" aria-label="Next photo">›</button>
                            <div class="sw-dots">
                                @foreach ($pics as $k => $src)
                                    <button type="button" x-on:click="go2({{ $k }})" :class="i === {{ $k }} && 'on'" aria-label="Photo {{ $k + 1 }}"></button>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="sw-nophoto">No photo yet</div>
                    @endif
                    <span class="sw-stamp keep" :style="`opacity: ${Math.max(0, dx) / 110}`">KEEP</span>
                    <span class="sw-stamp nope" :style="`opacity: ${Math.max(0, -dx) / 110}`">PASS</span>
                    <span class="sw-price">{{ $card->priceLabel() }}</span>
                    <span class="sw-score" title="Overall match score">Match {{ $card->score }}</span>
                </div>
                <div class="sw-body" x-on:pointerdown="down($event)" x-on:pointermove="move($event)" x-on:pointerup="up()" x-on:pointercancel="up()">
                    @if ($card->suggested_room)
                        <a class="sw-room" href="{{ \App\Support\PlanRooms::url($card->suggested_room) }}" title="See it on the floor plan">For {{ \App\Support\PlanRooms::the($card->suggested_room) }} ›</a>
                    @else
                        <span class="sw-room">{{ $card->wishlistItem?->label() }}</span>
                    @endif
                    <div class="sw-headline">
                        @if ($card->style_score !== null)
                            <span class="sw-style {{ $card->style_score >= 7 ? 'ok' : ($card->style_score <= 3 ? 'bad' : '') }}" title="{{ $card->wishlistItem?->isOwners() ? 'How well it matches the Warm Industrial style' : 'How well it matches your style' }}">Style {{ $card->style_score }}/10</span>
                        @endif
                        @if ($card->upgrade_score !== null)
                            <span class="sw-style {{ $card->upgrade_score >= 7 ? 'ok' : ($card->upgrade_score <= 3 ? 'bad' : '') }}" title="How much cheap fixes could improve it">Upgradable {{ $card->upgrade_score }}/10</span>
                        @endif
                    </div>
                    <p class="sw-kicker">{{ $card->wishlistItem?->label() }}</p>
                    <h2 class="sw-title"><a href="{{ $card->url }}" target="_blank" rel="noopener">{{ $card->title }}</a></h2>
                    @php($src = ($card->source === 'craigslist' || str_contains((string) $card->url, 'craigslist.org')) ? 'Craigslist' : (\Illuminate\Support\Str::headline((string) $card->source) ?: null))
                    @php($hasLink = $card->url && str_starts_with($card->url, 'http') && $card->source !== 'friend')
                    <div class="sw-where" x-on:pointerdown.stop>
                        @if ($card->location)
                            <a class="sw-loc" href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($card->location) }}" target="_blank" rel="noopener noreferrer" title="Show on a map">
                                <x-filament::icon icon="heroicon-m-map-pin" class="h-4 w-4" /> {{ $card->location }}
                            </a>
                        @else
                            <span class="sw-loc muted"><x-filament::icon icon="heroicon-m-map-pin" class="h-4 w-4" /> Location not listed</span>
                        @endif
                        @if ($hasLink)
                            <a class="sw-open" href="{{ $card->url }}" target="_blank" rel="noopener noreferrer">View on {{ $src ?? 'the listing' }} <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-4 w-4" /></a>
                        @endif
                    </div>
                    @if ($card->detailList())
                        <dl class="sw-details">
                            @foreach ($card->detailList() as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    <p class="sw-meta">Found {{ $card->first_seen_at?->diffForHumans() }}</p>
                    <div class="sw-badges">
                        @if ($fit)<span class="sw-badge {{ $fitClass }}">{{ $fit['label'] }}</span>@endif
                        @if ($card->weight_limit_lbs)<span class="sw-badge">Holds {{ $card->weight_limit_lbs }} lb</span>@endif
                        @php($tall = $fit['tall'] ?? null)
                        @if ($tall && $tall['status'] === 'good')<span class="sw-badge ok">Tall-friendly</span>
                        @elseif ($tall && $tall['status'] === 'warn')<span class="sw-badge bad">{{ $card->wishlistItem?->isOwners() ? 'Small for 6\'5"' : 'Small for a tall frame' }}</span>
                        @elseif ($tall && $tall['status'] === 'unknown')<span class="sw-badge">Tall fit: ask</span>@endif
                    </div>
                    @if (! empty($fit['notes']))
                        <p class="sw-fit">{{ implode(' ', $fit['notes']) }}</p>
                    @endif
                    @if (! empty($tall['note']))
                        <p class="sw-fit">{{ $tall['note'] }}</p>
                    @endif
                    @php($room = $rooms[$card->suggested_room] ?? null)
                    @if ($card->suggestion || $room)
                        <div class="sw-roomidea">
                            <p class="sw-kicker">Room idea @if ($card->suggested_room)· <a class="underline" href="{{ \App\Support\PlanRooms::url($card->suggested_room) }}">{{ $card->suggested_room }}</a>@endif</p>
                            @if ($room)
                                <a href="{{ $room['img'] }}" target="_blank" rel="noopener" title="Open full size"><img src="{{ $room['img'] }}" alt="{{ $card->suggested_room }} design" loading="lazy"></a>
                            @endif
                            <p class="sw-idea">{{ $card->suggestion ?? 'See the room plan for where it would go.' }}</p>
                        </div>
                    @endif
                    @php($examples = $card->wishlistItem?->examples()->where('status', 'kept')->take(3)->get() ?? collect())
                    <div class="sw-examples">
                        @if ($examples->isNotEmpty())
                            <p class="sw-kicker">Your example{{ $examples->count() > 1 ? 's' : '' }}</p>
                            <div class="sw-ex-row">
                                @foreach ($examples as $ex)
                                    <a class="sw-ex" href="{{ $ex->url ?: '#' }}" target="_blank" rel="noopener">
                                        @if ($ex->image_url)<img src="{{ $ex->image_url }}" alt="" loading="lazy">@endif
                                        <span>{{ \Illuminate\Support\Str::limit($ex->title, 40) }}@if ($ex->store) · {{ $ex->store }}@endif</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        @if (! $examples->contains('listing_id', $card->id))
                            <button type="button" class="sw-link" wire:click="useAsExample({{ $card->id }})" wire:loading.attr="disabled" wire:target="useAsExample">
                                <x-filament::icon icon="heroicon-m-bookmark" class="h-4 w-4" /> Use as example for {{ $card->wishlistItem?->name }}
                            </button>
                        @endif
                    </div>
                    @if ($card->upgrades)
                        <details class="sw-ask" open>
                            <summary>Upgrade ideas</summary>
                            <ul class="sw-upgrades">
                                @foreach ($card->upgrades as $u)<li><span>{{ $u['idea'] }}</span><span class="sw-cost">{{ $u['cost'] }}</span></li>@endforeach
                            </ul>
                        </details>
                    @endif
                    @if ($card->reasons)
                        <ul class="sw-why">@foreach (array_slice($card->reasons, 0, 6) as $r)<li>{{ $r }}</li>@endforeach</ul>
                    @endif
                    @if ($chatAllowed)
                    @php($chats = $card->chats()->get())
                    <details class="sw-ask sw-chat" @if ($chats->isNotEmpty()) open @endif>
                        <summary>Ask Claude about this</summary>
                        @foreach ($chats as $c)
                            <div class="sw-msg {{ $c->role }}">{!! \Illuminate\Support\Str::markdown($c->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                        @endforeach
                        @if ($chatNotice)<p class="sw-meta">{{ $chatNotice }}</p>@endif
                        @if (! $chatReady)
                            <p class="sw-meta">Add <code>ANTHROPIC_API_KEY</code> to <code>.env</code> on your Mac to turn this on.</p>
                        @endif
                        <form wire:submit="ask({{ $card->id }})" class="sw-chatform">
                            <textarea class="sw-note" rows="2" wire:model="question" placeholder="Will it fit in both kids' rooms? How much weight does the top bunk hold?" @disabled(! $chatReady)></textarea>
                            <button type="submit" class="sw-btn primary" wire:loading.attr="disabled" wire:target="ask" @disabled(! $chatReady)>
                                <span wire:loading.remove wire:target="ask">Ask</span><span wire:loading wire:target="ask">Thinking…</span>
                            </button>
                        </form>
                    </details>
                    @endif
                    @include('filament.pages.partials.ask-seller', ['l' => $card, 'open' => false])
                </div>
            </div>
            <div class="sw-actions">
                <button type="button" class="sw-round nope" wire:click="decline({{ $card->id }})" wire:loading.attr="disabled" wire:target="keep, decline, later" aria-label="Pass">
                    <x-filament::icon icon="heroicon-m-x-mark" class="h-8 w-8" />
                </button>
                <button type="button" class="sw-round later" wire:click="later({{ $card->id }})" wire:loading.attr="disabled" wire:target="keep, decline, later" aria-label="Later: need more info" title="Later: need more info">
                    <x-filament::icon icon="heroicon-m-clock" class="h-6 w-6" />
                </button>
                <button type="button" class="sw-round keep" wire:click="keep({{ $card->id }})" wire:loading.attr="disabled" wire:target="keep, decline, later" aria-label="Keep">
                    <x-filament::icon icon="heroicon-m-heart" class="h-8 w-8" />
                </button>
            </div>
            <p class="sw-hint">Swipe the card's text right to keep, left to pass. Swipe the photos to see them all. The clock parks it in Later.</p>
        @else
            <x-filament::section>
                <p class="sw-done">All caught up. New matches show up here after each search.</p>
                <p class="sw-meta"><a class="underline" href="{{ \App\Filament\Resources\Listings\ListingResource::getUrl() }}">See everything you kept</a></p>
            </x-filament::section>
        @endif
    </div>

    <style>
        .sw-wrap { max-width: 28rem; width: 100%; margin: 0 auto; display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
        /* Phones: nothing inside the card may be wider than the screen (wide plan images, long titles, badge rows). */
        .sw-wrap > *, .sw-card, .sw-body > *, .sw-roomidea > *, .sw-examples > * { min-width: 0; max-width: 100%; }
        .sw-body, .sw-roomidea, .sw-examples { grid-template-columns: minmax(0, 1fr); }
        .sw-card img { max-width: 100%; }
        .sw-card, .sw-photo, .sw-strip { width: 100%; }
        .sw-strip img { min-width: 0; }
        .sw-title, .sw-meta, .sw-fit, .sw-idea, .sw-room, .sw-kicker { overflow-wrap: anywhere; }
        .sw-headline { display: flex; gap: .4rem; }
        .sw-top { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; }
        .sw-left { font-weight: 600; margin-right: auto; }
        .sw-select { border-radius: .5rem; font-size: .875rem; padding: .35rem 2rem .35rem .6rem; border: 1px solid rgb(120 113 108 / .35); background: transparent; }
        .sw-undo { font-size: .875rem; text-decoration: underline; }
        .sw-card { border-radius: 1.25rem; overflow: hidden; background: var(--color-white, #fff); box-shadow: 0 10px 30px rgb(0 0 0 / .12); touch-action: pan-y; user-select: none; }
        .dark .sw-card { background: rgb(41 37 36); }
        .sw-photo { position: relative; aspect-ratio: 4 / 3; background: rgb(120 113 108 / .15); cursor: grab; touch-action: pan-y; }
        .sw-photo { cursor: default; touch-action: auto; }
        .sw-photo { background: linear-gradient(100deg, rgb(120 113 108 / .14) 30%, rgb(200 150 62 / .22) 50%, rgb(120 113 108 / .14) 70%); background-size: 250% 100%; animation: sh-shimmer 1.3s ease-in-out infinite; }
        .sw-card { animation: sw-in .38s cubic-bezier(.2, .8, .2, 1.15) both; transition: opacity .2s, filter .2s; }
        .sw-card.sw-busy { opacity: .6; filter: saturate(.5); pointer-events: none; }
        @keyframes sw-in { from { opacity: 0; scale: .94; translate: 0 14px; } to { opacity: 1; scale: 1; translate: 0 0; } }
        .sw-round { transition: transform .12s, opacity .2s; }
        .sw-round:active { transform: scale(.9); }
        .sw-round:disabled { opacity: .5; }
        @media (prefers-reduced-motion: reduce) { .sw-card, .sw-photo { animation: none; } }
        .sw-strip { display: flex; height: 100%; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; overscroll-behavior-x: contain; }
        .sw-strip::-webkit-scrollbar { display: none; }
        .sw-strip img { flex: 0 0 100%; width: 100%; height: 100%; object-fit: cover; scroll-snap-align: center; user-select: none; }
        .sw-count { position: absolute; top: .75rem; right: .75rem; padding: .15rem .55rem; border-radius: 999px; background: rgb(0 0 0 / .6); color: #fff; font-size: .8rem; font-weight: 600; }
        .sw-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 2.25rem; height: 2.25rem; border-radius: 999px; background: rgb(255 255 255 / .85); color: #111; font-size: 1.5rem; line-height: 1; display: grid; place-items: center; }
        .sw-nav.prev { left: .5rem; } .sw-nav.next { right: .5rem; }
        .sw-dots { position: absolute; bottom: 3rem; left: 0; right: 0; display: flex; justify-content: center; gap: .3rem; flex-wrap: wrap; padding: 0 3rem; }
        .sw-dots button { width: .45rem; height: .45rem; border-radius: 999px; background: rgb(255 255 255 / .55); box-shadow: 0 0 2px rgb(0 0 0 / .4); }
        .sw-dots button.on { background: #fff; width: 1.1rem; }
        .sw-body { cursor: grab; touch-action: pan-y; }
        .sw-roomidea { display: grid; gap: .5rem; padding: .7rem; border-radius: .75rem; background: rgb(16 185 129 / .08); }
        .sw-roomidea img { width: 100%; height: auto; border-radius: .6rem; background: #fff; }
        .sw-headline { justify-content: flex-start; flex-wrap: wrap; }
        .sw-examples { display: grid; gap: .45rem; }
        .sw-ex-row { display: flex; gap: .5rem; overflow-x: auto; }
        .sw-ex { flex: 0 0 9rem; display: grid; gap: .25rem; font-size: .75rem; line-height: 1.3; color: inherit; }
        .sw-ex img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: .5rem; background: rgb(120 113 108 / .12); }
        .sw-link { display: inline-flex; align-items: center; gap: .35rem; font-size: .85rem; font-weight: 600; color: rgb(29 107 82); justify-self: start; }
        .sw-details { display: flex; flex-wrap: wrap; gap: .25rem .9rem; margin: .35rem 0 .15rem; font-size: .85rem; }
        .sw-details div { display: flex; gap: .3rem; min-width: 0; }
        .sw-details dt { color: rgb(120 113 108); }
        .sw-details dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        .sw-where { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin: .15rem 0; }
        .sw-loc { display: inline-flex; align-items: center; gap: .3rem; font-size: .9rem; font-weight: 600; color: inherit; text-decoration: none; min-width: 0; }
        .sw-loc.muted { color: rgb(120 113 108); font-weight: 400; }
        .sw-open { display: inline-flex; align-items: center; gap: .3rem; font-size: .85rem; font-weight: 700; padding: .35rem .75rem; border-radius: 999px; border: 1px solid var(--primary-600); color: var(--primary-600); text-decoration: none; white-space: nowrap; }
        .sw-getcontact { border: 1px dashed rgb(214 211 209); border-radius: .75rem; padding: .6rem .75rem; font-size: .9rem; }
        .sw-getcontact .sw-steps { margin: .25rem 0 0; padding-left: 1.1rem; display: grid; gap: .3rem; }
        .sw-linkbtn { color: rgb(29 107 82); font-weight: 600; text-decoration: underline; background: none; border: 0; padding: 0; cursor: pointer; }
        .sw-linkbtn.muted { color: rgb(120 113 108); font-weight: 400; }
        .sw-pasterow { display: flex; gap: .4rem; align-items: center; margin-top: .3rem; }
        .sw-pasterow input { flex: 1; min-width: 0; }
        .sw-contact { display: grid; gap: .5rem; grid-template-columns: minmax(0, 1fr); }
        .sw-cbtn { display: flex; align-items: center; justify-content: center; gap: .45rem; padding: .7rem 1rem; border-radius: 999px; font-weight: 700; font-size: .95rem; border: 1px solid rgb(120 113 108 / .4); text-align: center; }
        .sw-cbtn.primary { background: var(--primary-600); border-color: var(--primary-600); color: #fff; }
        .sw-upgrades { display: grid; gap: .4rem; margin-top: .5rem; font-size: .875rem; }
        .sw-upgrades li { display: flex; justify-content: space-between; gap: .75rem; }
        .sw-cost { white-space: nowrap; font-weight: 600; color: rgb(120 113 108); }
        .sw-nophoto { display: grid; place-items: center; height: 100%; color: rgb(120 113 108); }
        .sw-stamp { position: absolute; top: 1rem; padding: .2rem .6rem; border: 3px solid; border-radius: .4rem; font-weight: 800; font-size: 1.5rem; letter-spacing: .05em; opacity: 0; }
        .sw-stamp.keep { left: 1rem; color: #16a34a; transform: rotate(-12deg); }
        .sw-stamp.nope { right: 1rem; color: #dc2626; transform: rotate(12deg); }
        .sw-price, .sw-score { position: absolute; bottom: .75rem; padding: .2rem .6rem; border-radius: 999px; background: rgb(0 0 0 / .65); color: #fff; font-weight: 700; }
        .sw-price { left: .75rem; }
        .sw-score { right: .75rem; }
        .sw-body { padding: 1rem 1.1rem 1.25rem; display: grid; gap: .5rem; }
        .sw-kicker { font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: rgb(120 113 108); }
        .sw-title { font-size: 1.15rem; font-weight: 700; line-height: 1.3; }
        .sw-meta { font-size: .85rem; color: rgb(120 113 108); }
        .sw-badges { display: flex; flex-wrap: wrap; gap: .4rem; }
        .sw-badge { font-size: .75rem; font-weight: 600; padding: .15rem .55rem; border-radius: 999px; background: rgb(120 113 108 / .15); }
        .sw-badge.room { background: rgb(16 185 129 / .15); color: rgb(4 120 87); }
        .sw-badge.ok { background: rgb(22 163 74 / .15); color: rgb(21 128 61); }
        .sw-badge.warn { background: rgb(245 158 11 / .2); color: rgb(180 83 9); }
        .sw-badge.bad { background: rgb(220 38 38 / .15); color: rgb(185 28 28); }
        .sw-fit, .sw-idea { font-size: .875rem; line-height: 1.45; }
        .sw-why { font-size: .8rem; color: rgb(120 113 108); list-style: disc; padding-left: 1.1rem; }
        .sw-actions { display: flex; justify-content: center; gap: 1.5rem; align-items: center; }
        .sw-round { display: grid; place-items: center; width: 4rem; height: 4rem; border-radius: 999px; background: var(--color-white, #fff); box-shadow: 0 4px 14px rgb(0 0 0 / .12); }
        .dark .sw-round { background: rgb(41 37 36); }
        .sw-round.open { width: 3rem; height: 3rem; color: rgb(120 113 108); }
        .sw-round.nope { color: #dc2626; }
        .sw-round.keep { color: #16a34a; }
        .sw-hint { text-align: center; font-size: .75rem; color: rgb(120 113 108); }
        .sw-sheet { border-radius: 1.25rem; padding: 1.1rem; background: var(--color-white, #fff); box-shadow: 0 10px 30px rgb(0 0 0 / .12); display: grid; gap: .85rem; }
        .dark .sw-sheet { background: rgb(41 37 36); }
        .sw-sheet-head { display: flex; gap: .75rem; align-items: center; }
        .sw-sheet-head img { width: 4rem; height: 3rem; object-fit: cover; border-radius: .5rem; }
        .sw-sheet-title { font-weight: 600; line-height: 1.3; }
        .sw-q { font-weight: 600; }
        .sw-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .sw-chip { padding: .45rem .8rem; border-radius: 999px; font-size: .875rem; border: 1px solid rgb(120 113 108 / .4); }
        .sw-chip.on { background: rgb(29 107 82); border-color: rgb(29 107 82); color: #fff; }
        .sw-note { width: 100%; border-radius: .6rem; border: 1px solid rgb(120 113 108 / .35); background: transparent; padding: .5rem .65rem; font-size: .9rem; }
        .sw-sheet-actions { display: flex; justify-content: space-between; }
        .sw-btn { padding: .55rem 1.1rem; border-radius: .6rem; font-weight: 600; }
        .sw-btn.primary { background: rgb(29 107 82); color: #fff; }
        .sw-btn.ghost { text-decoration: underline; }
        .sw-done { font-weight: 600; margin-bottom: .25rem; }
        .sw-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: .25rem; padding: .25rem; border-radius: .75rem; background: rgb(120 113 108 / .12); }
        .sw-tabs button { padding: .45rem; border-radius: .55rem; font-weight: 600; font-size: .9rem; }
        .sw-tabs button.on { background: var(--color-white, #fff); box-shadow: 0 1px 3px rgb(0 0 0 / .1); }
        .dark .sw-tabs button.on { background: rgb(41 37 36); }
        .sw-tabs span { font-weight: 500; color: rgb(120 113 108); margin-left: .25rem; }
        .sw-headline { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
        .sw-room { font-weight: 700; color: rgb(4 120 87); }
        .dark .sw-room { color: rgb(52 211 153); }
        .sw-style { font-weight: 700; font-size: .85rem; padding: .15rem .6rem; border-radius: 999px; background: rgb(120 113 108 / .15); white-space: nowrap; }
        .sw-style.ok { background: rgb(22 163 74 / .15); color: rgb(21 128 61); }
        .sw-style.bad { background: rgb(220 38 38 / .15); color: rgb(185 28 28); }
        .sw-round.later { width: 3.25rem; height: 3.25rem; color: rgb(180 83 9); }
        .sw-ask { border-top: 1px solid rgb(120 113 108 / .2); padding-top: .6rem; }
        .sw-ask summary { font-weight: 600; cursor: pointer; font-size: .9rem; }
        .sw-ask-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .5rem; }
        .sw-ask-actions a, .sw-ask-actions button { font-size: .85rem; padding: .4rem .75rem; border-radius: .5rem; border: 1px solid rgb(120 113 108 / .35); font-weight: 600; }
        .sw-row { display: grid; grid-template-columns: 6rem 1fr; gap: .85rem; padding: .85rem; border-radius: 1rem; background: var(--color-white, #fff); box-shadow: 0 4px 14px rgb(0 0 0 / .08); }
        .dark .sw-row { background: rgb(41 37 36); }
        .sw-row-photo img, .sw-row-photo span { width: 6rem; height: 4.5rem; object-fit: cover; border-radius: .6rem; display: grid; place-items: center; background: rgb(120 113 108 / .15); font-size: .75rem; }
        .sw-row-body { display: grid; gap: .3rem; min-width: 0; }
        .sw-row-actions { display: flex; justify-content: flex-end; gap: .5rem; margin-top: .25rem; }
        .sw-btn.danger { color: #dc2626; }
        .sw-chat { display: block; }
        .sw-msg { margin-top: .6rem; padding: .6rem .75rem; border-radius: .75rem; font-size: .9rem; line-height: 1.5; }
        .sw-msg.user { background: rgb(29 107 82 / .12); margin-left: 2rem; }
        .sw-msg.assistant { background: rgb(120 113 108 / .1); margin-right: 1rem; }
        .sw-msg ul { list-style: disc; padding-left: 1.1rem; } .sw-msg p + p, .sw-msg p + ul { margin-top: .4rem; }
        .sw-chatform { display: grid; grid-template-columns: 1fr auto; gap: .5rem; align-items: end; margin-top: .6rem; }
        .sw-steps { list-style: decimal; padding-left: 1.2rem; font-size: .85rem; display: grid; gap: .4rem; margin-top: .5rem; }
        .sw-steps a { text-decoration: underline; }
        @media (hover: hover) and (pointer: fine) { .sw-phone-only { display: none; } }
    </style>
</x-filament-panels::page>
