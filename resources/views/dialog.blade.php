<dialog x-ref="dialog" @click.self="$refs.dialog.close()" class="m-auto max-h-[85dvh] w-[min(92%,460px)] rounded-2xl bg-[#20252d] text-white backdrop:bg-black/75">
    <div class="p-6">
        <button class="mb-2 ms-auto block" aria-label="بستن" @click="$refs.dialog.close()"><svg><use href="#close"/></svg></button>
        <form x-show="['join','register'].includes(panel)" :action="panel==='join'?'/login':'/register'" method="post" class="space-y-4">
            @csrf
            <input type="hidden" name="return" value="{{ request()->getPathInfo() }}">
            <h2 x-text="panel==='join'?'ورود به سینمالاگ':'عضویت در سینمالاگ'"></h2>
            <p class="text-sm text-gray-400">دفتر شخصی فیلم‌ها، امتیازها و نقدهای تو</p>
            @if($errors->any())<p role="alert" class="text-rose-300">{{ $errors->first() }}</p>@endif
            <input x-show="panel==='register'" :disabled="panel!=='register'" name="name" required maxlength="40" placeholder="نام نمایشی" autocomplete="nickname" value="{{ old('name') }}">
            <input x-ref="email" name="email" required type="email" dir="auto" placeholder="ایمیل" autocomplete="email" value="{{ old('email') }}">
            <input name="password" required type="password" :minlength="panel==='join'?1:10" maxlength="72" :placeholder="panel==='join'?'رمز عبور':'رمز عبور (حداقل ۱۰ نویسه)'" :autocomplete="panel==='join'?'current-password':'new-password'">
            <input x-show="panel==='register'" :disabled="panel!=='register'" name="password_confirmation" required type="password" placeholder="تکرار رمز عبور" autocomplete="new-password">
            <label x-show="panel==='join'" class="flex items-center gap-2 text-sm"><input type="checkbox" class="w-auto accent-gold" name="remember" value="1">مرا به خاطر بسپار</label>
            <button class="primary w-full" x-text="panel==='join'?'ورود':'ساخت حساب'"></button>
            <button type="button" class="w-full text-sm text-gold" @click="panel=panel==='join'?'register':'join'" x-text="panel==='join'?'حساب نداری؟ عضو شو':'عضو هستی؟ وارد شو'"></button>
        </form>
        <div x-show="['search','list','write'].includes(panel)">
            <h2 x-show="panel==='write'" class="mb-4">درباره‌ی کدام فیلم می‌نویسی؟</h2>
            <input x-show="panel!=='list'" x-ref="search" x-model="query" placeholder="نام فیلم یا کارگردان" aria-label="نام فیلم یا کارگردان">
            <h2 x-show="panel==='list'" x-text="collection.title"></h2>
            <p x-show="!results.length" class="mt-5">فیلمی پیدا نشد.</p>
            <template x-for="item in panel==='list'?collection.ids.map(id=>byId(id)):results" :key="item.id">
                <button class="mt-4 flex w-full items-center gap-4 text-start" @click="panel==='write' ? location.assign('/films/'+item.id+'#write') : details(item)">
                    <img :src="item.poster" class="w-12 rounded" alt="">
                    <span><span x-text="item.title"></span><small dir="ltr" class="block text-gray-400" x-text="item.english+' ('+item.year+')'"></small></span>
                </button>
            </template>
        </div>
    </div>
</dialog>
