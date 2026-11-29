<div x-data="{ copied: false, copy() { const i = this.$refs.url; i.select(); (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(() => document.execCommand('copy')).finally(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }" class="grid gap-3">
    <input x-ref="url" readonly value="{{ $url }}" class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm dark:border-white/10 dark:bg-white/5" onclick="this.select()">
    <div class="flex flex-wrap gap-2">
        <x-filament::button size="sm" icon="heroicon-m-clipboard" x-on:click="copy()"><span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span></x-filament::button>
        <x-filament::button size="sm" color="gray" icon="heroicon-m-share" x-show="navigator.share" x-on:click="navigator.share({ title: 'Sparkhouse', text: 'Sparkhouse searches Craigslist for furniture for you. Set it up here:', url: @js($url) })">Share…</x-filament::button>
    </div>
    <p class="text-sm text-gray-500">Works once: it makes one account. They pick their area, what they want and their style, then get matches by email about 30 minutes later.</p>
</div>
