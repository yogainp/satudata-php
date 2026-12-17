@if (count($skipped ?? []) > 0)
    <p class="flex items-start gap-1.5 text-[11px] text-slate-500 mt-3">
        <i data-lucide="info" class="w-3 h-3 mt-0.5 shrink-0" aria-hidden></i>
        <span>
            Bagian ini tidak menampilkan:
            @foreach ($skipped as $i => $s)
                @if ($i > 0); @endif <code class="font-mono text-[10px]">{{ $s['slug'] }}</code> ({{ $s['reason'] }})
            @endforeach
            .
        </span>
    </p>
@endif
