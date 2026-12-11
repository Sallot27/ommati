{{-- Text size for reading pages: smaller / larger, remembered on this device. --}}
<div class="flex items-center rounded-full bg-surface-2" role="group" aria-label="حجم الخط">
    <button type="button" @click="$store.prefs.setSize($store.prefs.size - 1)" :disabled="$store.prefs.size <= 1" class="press grid size-11 place-items-center rounded-full text-[0.95rem] font-semibold disabled:opacity-40" aria-label="تصغير الخط">أ−</button>
    <button type="button" @click="$store.prefs.setSize($store.prefs.size + 1)" :disabled="$store.prefs.size >= 5" class="press grid size-11 place-items-center rounded-full text-[1.15rem] font-semibold disabled:opacity-40" aria-label="تكبير الخط">أ+</button>
</div>
