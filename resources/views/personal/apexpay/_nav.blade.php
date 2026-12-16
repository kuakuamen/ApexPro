{{-- Abas do Apex Pay: as mesmas do menu lateral --}}
<style>
.fin-lnav { display: flex; gap: 4px; background: #fff; border: 1px solid #ececf3; border-radius: 14px; padding: 4px; overflow-x: auto; scrollbar-width: none; margin-bottom: 18px; box-shadow: 0 1px 2px rgba(20,20,40,.03); }
.fin-lnav::-webkit-scrollbar { display: none; }
.fin-lnav a { padding: 9px 14px; border-radius: 10px; font-size: 13.5px; font-weight: 600; color: #6b6b80; white-space: nowrap; flex-shrink: 0; transition: .12s; }
.fin-lnav a:hover { background: #f6f7fb; color: #14141c; }
.fin-lnav a.on { background: #f5f3ff; color: #5b21b6; box-shadow: inset 0 0 0 1px #ddd6fe; }
</style>
<nav class="fin-lnav" aria-label="Seções do Apex Pay">
    @foreach(\App\Support\CardSubscriptions::sections() as $key => $label)
        <a href="{{ route('personal.apexpay.' . $key) }}" class="{{ $key === $current ? 'on' : '' }}" @if($key === $current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<script>
    // No celular, deixa a aba atual à vista
    document.querySelectorAll(".wl [aria-current=page]").forEach(a => { a.parentElement.scrollLeft = a.offsetLeft - a.parentElement.offsetLeft - 60; });
</script>
