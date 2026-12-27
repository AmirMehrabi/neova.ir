@props(['artist'])
@if(auth()->id()!==$artist->id)
<button class="rounded-sm border px-2.5 py-1.5 text-xs font-bold" @click="follow({{ $artist->id }})" :class="following.includes({{ $artist->id }})?'border-white/30':'bg-white text-black'" x-text="following.includes({{ $artist->id }})?'دنبال می‌کنی':'دنبال کردن'"></button>
@endif
