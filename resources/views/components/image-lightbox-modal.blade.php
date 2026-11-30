<div x-data="{ open: false, src: '', alt: '' }"
    x-on:open-image-lightbox.window="src = $event.detail.src; alt = $event.detail.alt; open = true"
    x-on:keydown.escape.window="open = false"
    x-show="open" x-cloak x-transition.opacity
    x-on:click.self="open = false"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/80 p-4 sm:p-8"
    role="dialog" aria-modal="true" aria-label="Image preview">
    <button type="button" x-on:click="open = false"
        class="absolute right-4 top-4 rounded-full bg-white/10 px-4 py-2 text-sm font-semibold text-white hover:bg-white/20"
        aria-label="Close image preview">Close</button>
    <img :src="src" :alt="alt" class="max-h-full max-w-full rounded-xl bg-white object-contain p-2 shadow-2xl">
</div>
