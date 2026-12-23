import Alpine from 'alpinejs';

const films = [
    [0, 'تلماسه: بخش دوم', 'Dune: Part Two', 2024, 'دنی ویلنوو'],
    [3, 'زندگی‌های گذشته', 'Past Lives', 2023, 'سلین سونگ'],
    [2, 'اوپنهایمر', 'Oppenheimer', 2023, 'کریستوفر نولان'],
    [6, 'جدایی نادر از سیمین', 'A Separation', 2011, 'اصغر فرهادی'],
    [1, 'ربات وحشی', 'The Wild Robot', 2024, 'کریس سندرز'],
    [5, 'میان‌ستاره‌ای', 'Interstellar', 2014, 'کریستوفر نولان'],
    [7, 'انگل', 'Parasite', 2019, 'بونگ جون هو'],
    [8, 'هتل بزرگ بوداپست', 'The Grand Budapest Hotel', 2014, 'وس اندرسن'],
    [9, 'لا لا لند', 'La La Land', 2016, 'دیمین شزل'],
    [10, 'ویپلش', 'Whiplash', 2014, 'دیمین شزل'],
    [11, 'بلید رانر ۲۰۴۹', 'Blade Runner 2049', 2017, 'دنی ویلنوو'],
    [4, 'ماده', 'The Substance', 2024, 'کورالی فارژا'],
].map(([id, title, english, year, director]) =>
    ({ id, title, english, year, director, poster: '/images/'+id+'.jpg' }));

const normalize = text => text.toLowerCase().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\s\u200c:‌-]/g,'');

Alpine.data('cinemalog', () => ({
    films, collection: {ids:[]}, archiveQuery: '', order: 'recent', menu: false, panel: '', query: '',
    ...window.cinema,
    film: films.find(item=>item.id===window.cinema.selected) || films[10],
    friends:false,
    counts(item){return this.stats.find(row=>row.film===item.id)||{}},
    tab:'saved', busy:false, notice:'', text:'', timer:null, choices:[],
    init(){
        if(this.screen==='library'&&location.hash==='#lists') this.tab='lists';
        if(this.selected!==null && location.hash.startsWith('#review-')) {
            this.$nextTick(()=>document.getElementById(location.hash.slice(1))?.scrollIntoView());
        }
        this.text=this.entry.review || '';
        if(this.selected!==null && location.hash==='#write' && !this.authError) {
            if(this.name) this.$nextTick(()=>this.$refs.review.focus());
            else this.open('join');
        }
        if(this.screen==='login'||this.authError) this.open(this.authError||'join');
        if(this.selected!==null) document.title=this.film.title+' | سینمالاگ';
    },
    get entry(){return this.entries.find(row=>row.film===this.film.id)||{}},
    get statsForFilm(){return this.stats.find(row=>row.film===this.film.id)},
    get library(){return this.entries.filter(row=>row[this.tab])},
    get related(){return films.filter(item=>item.id!==this.film.id).sort((a,b)=>Number(b.director===this.film.director)-Number(a.director===this.film.director)).slice(0,4)},
    date(value){return new Date(value+'T12:00:00').toLocaleDateString('fa-IR',{dateStyle:'medium'})},
    lists: [
        {title:'سفر به جهان‌های دیگر', ids:[5, 11, 0, 1]},
        {title:'موسیقی، رویا و جاه‌طلبی', ids:[10, 9, 8]},
        {title:'آدم‌ها و انتخاب‌های سخت', ids:[6, 3, 7, 2]},
    ],
    get archive() {
        const ranked = [...this.editorial, ...this.community];
        const ids = [...new Set([...ranked.map(review=>review.id), ...films.map(item=>item.id)])];
        const matches = ids.map(id=>this.byId(id)).filter(item=>
            normalize(item.title + item.english + item.director).includes(normalize(this.archiveQuery))
        );
        if(this.order==='year') matches.sort((a,b)=>b.year-a.year);
        if(this.order==='rating') matches.sort((a,b)=>this.score(b)-this.score(a));
        return matches;
    },
    score(item) {
        return Number(this.editorial.find(review=>review.id===item.id)?.rating || this.counts(item).score || 0);
    },
    readReview(random = false) {
        const reviews = this.editorial.length ? this.editorial : this.community;
        const review = reviews[random ? Math.floor(Math.random()*reviews.length) : 0];
        location.assign('/films/'+review.id+'#review-'+review.user_id);
    },
    byId(id) { return films.find(f => f.id === id) },
    get results() {
        return films.filter(f => normalize(f.title + f.english + f.director).includes(normalize(this.query)));
    },
    open(panel) {
        this.menu = false;
        this.panel = panel;
        this.query = '';
        this.$nextTick(() => {
            this.$refs.dialog.showModal();
            this.$refs.dialog.scrollTop = 0;
            if (panel === 'search' || panel === 'write') this.$refs.search.focus();
            if (panel === 'join'||panel==='register') this.$refs.email.focus();
        });
    },
    details(film){location.assign('/films/'+film.id)},
    flash(message){
        this.notice=message;
        clearTimeout(this.timer);
        this.timer=setTimeout(()=>this.notice='',3200);
    },
    async update(key,value){
        if(!this.name) return this.open('join');
        if(this.busy) return;
        if(key==='watched'&&!value&&(this.entry.rating||this.entry.review)&&!confirm('با حذف تماشا، امتیاز و نقدت هم حذف می‌شود. ادامه می‌دهی؟')) return;
        this.busy=true;
        try{
            const response=await fetch('/entries/'+this.film.id,{
                method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                body:JSON.stringify({[key]:value})
            });
            if(!response.ok) throw new Error();
            const row=await response.json();
            const counts=this.statsForFilm || {film:row.film,votes:0,score:0};
            const sum=Number(counts.score)*counts.votes-Number(this.entry.rating||0)+Number(row.rating||0);
            counts.votes+=Number(!!row.rating)-Number(!!this.entry.rating);
            counts.score=counts.votes?sum/counts.votes:0;
            if(!this.statsForFilm)this.stats.push(counts);
            this.entries=[row,...this.entries.filter(item=>item.film!==row.film)];
            if(key==='review'||(key==='watched'&&!value)) this.text=row.review||'';
            if(key==='rating'||key==='review'||key==='watched'){
                const section = this.isEditor ? 'editorial' : 'community';
                this[section]=this[section].filter(item=>item.user_id!==row.user_id);
                if(row.review)this[section].unshift({user:this.name,id:row.film,user_id:row.user_id,body:row.review,rating:row.rating});
            }
            this.flash('تغییرات ذخیره شد');
        }catch{this.flash('ذخیره نشد. صفحه را تازه کن و دوباره تلاش کن.')}
        finally{this.busy=false}
    }
}));
Alpine.start();
