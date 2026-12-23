<div class="wrap space-y-8 py-10">
    <div class="sheet flex flex-wrap items-center gap-4">
        <span class="grid size-14 place-items-center rounded-full bg-clay text-2xl font-black text-white" x-text="name.slice(0,1)"></span>
        <div class="me-auto min-w-0 wrap-anywhere"><h1 class="text-xl font-black" x-text="name"></h1><p class="eyebrow">{{ $admin?'مدیر':($staff?'ناظر':'عضو نئووا') }}</p></div>
        @if($staff)<a class="action" href="{{ $screen==='staff'?'/library':'/staff' }}">{{ $screen==='staff'?'دفتر من':'مدیریت' }}</a>@endif
        <form action="/logout" method="post">@csrf<button class="action">خروج</button></form>
    </div>
    @if($screen==='staff')
        @if($admin)
            <h2>مدیریت کاربران</h2>
            @foreach($members as $member)
                <form method="post" action="/roles/{{ $member->id }}" class="flex flex-wrap items-center gap-3 border-b border-ink/15 pb-3">
                    @csrf
                    <div class="me-auto min-w-0 wrap-anywhere">{{ $member->name }}<p class="text-sm text-muted">{{ $member->email }}</p></div>
                    @if($member->id!==auth()->id())
                        <select name="role" class="rounded-lg border border-ink/25 bg-paper p-2">
                            @foreach(['member'=>'عضو','moderator'=>'ناظر','admin'=>'مدیر'] as $value=>$label)
                                <option value="{{ $value }}" @selected($member->role===$value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="action">ذخیره</button>
                    @endif
                </form>
            @endforeach
            {{ $members->links() }}
        @endif
        <h2>نظارت بر نقدها</h2>
        @forelse($queue as $item)
            <form method="post" action="/reviews/{{ $item->user_id }}/{{ $item->id }}" class="sheet space-y-3" @submit="if(!confirm('نقد حذف شود؟'))$event.preventDefault()">
                @csrf @method('DELETE')
                <b>{{ $item->user }}</b> · <a class="eyebrow" href="/films/{{ $item->id }}" x-text="byId({{ $item->id }}).title"></a>
                <p class="wrap-anywhere">{{ $item->body }}</p><button class="action text-clay">حذف نقد</button>
            </form>
        @empty
            <p>نقدی برای بررسی وجود ندارد.</p>
        @endforelse
        {{ $queue->links() }}
    @else
        <div class="flex flex-wrap gap-2">
            @foreach(['saved'=>'لیست تماشا','watched'=>'دفتر تماشا','favorite'=>'محبوب‌ها','review'=>'نقدهای من','lists'=>'لیست‌های من'] as $key=>$label)
                <button class="action" :aria-pressed="tab==='{{ $key }}'" @click="tab='{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <section x-show="tab!=='lists'">
            <div class="sheet py-12 text-center" x-show="!library.length">
                <p class="mb-5 text-copy">هنوز فیلمی در این بخش نداری.</p>
                <button class="primary mx-auto" @click="open('search')">پیدا کردن فیلم</button>
            </div>
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-4 lg:grid-cols-6">
                <template x-for="row in library" :key="row.film">
                    <a class="cover-link" :href="'/films/'+row.film">
                        <img class="poster mb-3" :src="byId(row.film).poster" :alt="byId(row.film).title">
                        <b x-text="byId(row.film).title"></b>
                        <p class="eyebrow" x-show="row.watched" x-text="row.watched && date(row.watched)"></p>
                        <span class="text-clay" x-text="row.rating?'★ '+row.rating:''"></span>
                        <p x-show="tab==='review'" class="line-clamp-3 text-sm wrap-anywhere text-muted" x-text="row.review"></p>
                    </a>
                </template>
            </div>
        </section>
        <section x-show="tab==='lists'" x-data="{editing:null,title:''}" class="space-y-5">
            <details class="sheet" x-ref="editor">
                <summary class="cursor-pointer font-bold text-clay" x-text="editing?'ویرایش لیست':'ساخت لیست شخصی'">ساخت لیست شخصی</summary>
                <form method="post" action="/lists" class="mt-5 space-y-5">
                    @csrf
                    <input type="hidden" name="key" :value="editing">
                    <input x-model="title" name="title" placeholder="نام لیست" maxlength="70" required>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                        <template x-for="item in films">
                            <label class="relative cursor-pointer"><img :src="item.poster" :alt="item.title" class="poster" :class="choices.includes(item.id)&&'ring-3 ring-clay'"><input class="absolute top-2 right-2 size-5 accent-clay" type="checkbox" name="films[]" :value="item.id" x-model.number="choices"></label>
                        </template>
                    </div>
                    <button class="primary disabled:opacity-40" :disabled="!choices.length">ذخیره لیست</button>
                </form>
                <button x-show="editing" class="mt-4" @click="editing=null;title='';choices=[];$refs.editor.open=false">انصراف</button>
            </details>
            <template x-for="list in personal">
                <div class="sheet">
                    <div class="heading"><h2 x-text="list.title"></h2>
                        <button class="ms-auto me-4" @click="editing=list.key;title=list.title;choices=[...list.ids];$refs.editor.open=true;$refs.editor.scrollIntoView()">ویرایش</button>
                        <form method="post" :action="'/lists/'+list.key" @submit="if(!confirm('لیست حذف شود؟'))$event.preventDefault()">@csrf @method('DELETE')<button>حذف</button></form>
                    </div>
                    <div class="flex flex-wrap gap-3"><template x-for="id in list.ids"><a class="cover-link w-24" :href="'/films/'+id"><img class="poster" :src="byId(id).poster" :alt="byId(id).title"></a></template></div>
                </div>
            </template>
        </section>
    @endif
</div>
