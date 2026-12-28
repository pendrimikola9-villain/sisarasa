@php
    /** @var \App\Models\Reservation $reservation */
    $careGuide = $careGuides[$reservation->id]
        ?? app(\App\Services\FoodCareGuideService::class)->forItem($reservation->foodItem);
@endphp

<div class="mt-2.5 rounded-xl bg-amber-50/75 dark:bg-amber-950/35 border border-amber-200/80 dark:border-amber-800/60 p-3 text-[11px] text-slate-700 dark:text-slate-300 space-y-1">
    <div class="flex items-center justify-between gap-2">
        <p class="font-extrabold text-amber-900 dark:text-amber-300 text-xs">Panduan Simpan & Reheat</p>
        <span class="px-2 py-0.5 rounded-full bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/70 text-[10px] font-bold text-amber-800 dark:text-amber-300">
            #16
        </span>
    </div>
    <p><strong class="text-slate-800 dark:text-slate-100">Simpan:</strong> {{ $careGuide['storage'] }}</p>
    <p><strong class="text-slate-800 dark:text-slate-100">Reheat:</strong> {{ $careGuide['reheat'] }}</p>
    <p class="text-[10px] text-slate-500 dark:text-slate-400">
        <strong class="text-slate-700 dark:text-slate-200">Catatan:</strong> {{ $careGuide['note'] }}
    </p>
</div>