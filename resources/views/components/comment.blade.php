@props(['comment','track'])
<div id="comment-{{ $comment->id }}" class="mb-5 flex gap-3 border-b border-white/10 pb-4 {{ $comment->parent_id?'ms-10':'' }}" x-data="{form:''}" data-song="{{ json_encode($track->card()) }}">
<img class="size-10 rounded-full" src="{{ $comment->user->avatar() }}" alt="">
<div class="min-w-0 flex-1"><a href="{{ $comment->user->url() }}">{{ $comment->user->name }}</a>
<small class="ms-2 text-muted" x-text="relative('{{ $comment->created_at->toISOString() }}')"></small>
@if($comment->at_ms!==null)<button class="ms-3 text-accent" x-text="time({{ $comment->at_ms/1000 }})" @click="start(song($el),[],{{ $comment->at_ms/1000 }})"></button>@endif
<p class="my-2 break-words">{{ $comment->body }}</p>
<div class="flex gap-4 text-xs text-muted">
@if(!$comment->parent_id)<button @click="if(guard())form='reply'">پاسخ</button>@endif
@can('update',$comment)<button @click="form='edit'">ویرایش</button>@endcan
@can('delete',$comment)<form method="post" action="/comments/{{ $comment->id }}" onsubmit="return confirm('حذف نظر؟')">@csrf @method('DELETE')<button>حذف</button></form>@endcan
<button @click="report('comment',{{ $comment->id }})">گزارش</button></div>
<form x-show="form==='edit'" method="post" action="/comments/{{ $comment->id }}">@csrf @method('PATCH')<textarea name="body" required>{{ $comment->body }}</textarea><button>ذخیره</button></form>
<form x-show="form==='reply'" method="post" action="{{ $track->url() }}/comments">@csrf<input type="hidden" name="parent_id" value="{{ $comment->id }}"><textarea name="body" required></textarea><button>ارسال پاسخ</button></form>
</div></div>
