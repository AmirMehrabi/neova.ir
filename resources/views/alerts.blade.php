<x-layout title="اعلان‌ها"><div class="mx-auto max-w-2xl"><h1>اعلان‌ها</h1><button class="btn mb-4" @click="read(null);$el.closest('main').querySelectorAll('strong').forEach(e=>e.remove())">خواندن همه</button>
@forelse($items as $item)<a class="mb-2 block rounded bg-panel p-4" @click="read('{{ $item->id }}')" href="{{ $item->data['url'] }}">@unless($item->read_at)<strong class="text-accent">● </strong>@endunless{{ $item->data['message'] }} <small x-text="relative('{{ $item->created_at->toISOString() }}')"></small></a>@empty<p>اعلانی نداری.</p>@endforelse
{{ $items->links() }}</div></x-layout>
