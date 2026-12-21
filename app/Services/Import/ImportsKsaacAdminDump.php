<?php

namespace App\Services\Import;

use App\Enums\Site;
use App\Models\BoardMember;
use App\Models\Conference;
use App\Models\HeroSlide;
use App\Models\KidsStory;
use App\Models\LibraryItem;
use App\Models\LibraryPublisher;
use App\Models\News;
use App\Models\NewsletterSubscriber;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Publication;
use App\Models\PublicationCategory;
use App\Models\PurchaseRequest;
use App\Models\Redirect;
use App\Support\Import\HtmlPage;
use App\Support\Import\Spam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Second pass for ksaac.org from the old admin, captured as JSON (storage/app/private/import/ksaac_admin_dump.json and
 * ksaac_publishers.json, git-ignored: they hold names, phones and emails). Fills what the public pages do not show and is
 * matched on the same old ids as the crawl, so run it after the crawl steps. Every step is safe to re-run.
 */
trait ImportsKsaacAdminDump
{
    private ?array $dump = null;

    protected function adminSteps(): array
    {
        return [
            'admin' => fn () => $this->adminFields(),
            'sliders' => fn () => $this->sliders(),
            'board' => fn () => $this->board(),
            'purchases' => fn () => $this->purchases(),
            'newsletter' => fn () => $this->newsletter(),
            'library' => fn () => $this->library(),
            'views' => fn () => $this->views(),
            'redirects' => fn () => $this->redirects(),
        ];
    }

    /** @return array<string, mixed> one part of the dump; empty (with a warning) when the file is missing */
    private function dump(string $key, string $file = 'ksaac_admin_dump.json'): array
    {
        if ($file !== 'ksaac_admin_dump.json') {
            return $this->readDump($file)[$key] ?? [];
        }

        return ($this->dump ??= $this->readDump($file))[$key] ?? [];
    }

    private function readDump(string $file): array
    {
        $path = "import/{$file}";

        if (! Storage::disk('local')->exists($path)) {
            $this->client->problems[] = "Missing storage/app/private/{$path}; admin steps skipped.";

            return [];
        }

        return json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR);
    }

    private function adminFields(): void
    {
        foreach ($this->dump('pub_cats') as $row) {
            $category = PublicationCategory::updateOrCreate(['slug' => "category-{$row['id']}"], [
                'name' => self::both(HtmlPage::clean($row['txt_name_ar']), HtmlPage::clean($row['txt_name_en'])),
                'sort' => (int) $row['txt_sort'],
            ]);
            $this->attachOnce($category, 'image', $row['_imgs'][0] ?? null);
            $this->count('publication categories (admin)');
        }

        foreach ($this->dump('publications') as $row) {
            $this->adminPublication($row);
        }

        foreach ($this->dump('project_cats') as $row) {
            ProjectCategory::updateOrCreate(['slug' => "project-category-{$row['id']}"], [
                'name' => self::both(HtmlPage::clean($row['txt_name_ar']), HtmlPage::clean($row['txt_name_en'])),
                'sort' => (int) $row['txt_sort'],
            ]);
        }

        foreach ($this->dump('projects') as $row) {
            $project = Project::firstOrNew(['slug' => "project-{$row['id']}"]);
            $project->exists || $project->fill(['title' => self::both(HtmlPage::clean($row['txt_name_ar']), HtmlPage::clean($row['txt_name_en'])), 'is_published' => true]);
            $project->fill([
                'project_category_id' => ProjectCategory::where('slug', "project-category-{$row['cat']}")->value('id'),
                'sort' => (int) $row['txt_sort'],
            ])->save();
            $this->attachOnce($project, 'image', $row['_imgs'][0] ?? null);
            $this->count('projects (admin)');
        }

        foreach ($this->dump('news') as $row) {
            $news = News::firstOrNew(['slug' => "news-{$row['id']}"]);
            $news->exists || $news->fill(['title' => self::both(HtmlPage::clean($row['txt_name_ar']), HtmlPage::clean($row['txt_name_en'])), 'is_published' => true]);
            $news->excerpt = self::both(HtmlPage::clean($row['txt_desc_ar']), HtmlPage::clean($row['txt_desc_en']));
            // The old admin has no date field; take the first date written in the text, else leave it for editors.
            $news->published_at ??= self::arabicDate(strip_tags($news->getTranslation('title', 'ar', false).' '.$row['txt_desc_ar'].' '.$news->getTranslation('body', 'ar', false)));
            $news->save();
            $this->attachOnce($news, 'image', $row['_imgs'][0] ?? null);
            $this->count('news (admin)');
        }

        $this->adminConferences($this->dump('activities'));

        $pages = collect($this->dump('story_images'))->pluck('rows', 'story');

        foreach ($this->dump('stories') as $row) {
            $story = KidsStory::where('title->ar', HtmlPage::clean($row['txt_name_ar']))->first();
            $story?->update(['sort' => (int) $row['txt_sort']]);

            if ($story && $pages->has($row['id'])) {
                $this->storyPages($story, array_map(fn ($path) => $this->legacyUrl($path), $pages[$row['id']]));
            }
        }
    }

    /**
     * Make the story's pages exactly the old admin's page list, in its order. The public page showed fewer pages and
     * mixed in the cover and a DevExpress loading GIF, which the crawl attached as pages.
     *
     * @param  list<string>  $urls
     */
    private function storyPages(KidsStory $story, array $urls): void
    {
        $story->getMedia('pages')->reject(fn ($m) => in_array($m->getCustomProperty('source'), $urls, true))->each->delete();

        foreach ($urls as $url) {
            $this->attach($story, 'pages', $url);
        }

        $bySource = $story->refresh()->getMedia('pages')->keyBy(fn ($m) => $m->getCustomProperty('source'));
        Media::setNewOrder(collect($urls)->map(fn ($url) => $bySource->get($url)?->id)->filter()->values()->all());
    }

    private function adminPublication(array $row): void
    {
        $publication = Publication::firstOrNew(['slug' => "publication-{$row['id']}"]);
        $withoutLabel = fn (?string $author) => HtmlPage::clean(preg_replace('/^\s*المؤلف\s*:\s*/u', '', (string) $author));
        $year = (int) $row['txt_year'];

        if (! $publication->exists) {
            $publication->fill(['title' => self::both(HtmlPage::clean($row['txt_name_ar']), HtmlPage::clean($row['txt_name_en'])), 'is_published' => true]);
        }

        // The crawl keeps an edited Arabic author, but it carries the old "المؤلف:" label too.
        self::setTranslations($publication, 'author', array_filter([
            'ar' => $withoutLabel($publication->getTranslation('author', 'ar', false)) ?: $withoutLabel($row['txt_auter_ar']),
            'en' => self::english(HtmlPage::clean($row['txt_auter_en'])),
        ]));

        $publication->fill([
            'publication_category_id' => PublicationCategory::where('slug', "category-{$row['cat']}")->value('id') ?? $publication->publication_category_id,
            // The old admin holds 1 where the count was never entered.
            'pages' => (int) $row['asp_from'] > 1 ? (int) $row['asp_from'] : null,
            'year' => $publication->year ?? ($year >= 1900 ? $year : null),
            'price' => self::price($row['txt_price']) ?? $publication->price,
            'sort' => (int) $row['txt_sort'],
            'requires_login' => (bool) $row['CheckBox1'],
        ]);
        // Private books were hidden from the old public site; the login gate is not built yet, so keep them unpublished.
        $publication->requires_login && $publication->is_published = false;
        $publication->save();

        $this->attachOnce($publication, 'cover', $row['_imgs'][0] ?? null);

        if ($this->withPdfs) {
            $this->attachOnce($publication, 'file', $row['_files'][0] ?? null);
        }

        $this->count('publications (admin)');
    }

    /**
     * The crawl keyed conferences by list position (conference-1…); re-key them on the old id, matched on the title.
     * Slugs swap between records, so every match is parked on a temporary slug first; the old address is redirected.
     */
    private function adminConferences(array $rows): void
    {
        $pending = Conference::all();
        $matches = [];

        foreach ($rows as $row) {
            $title = HtmlPage::clean($row['txt_name_ar']);
            $conference = $pending->first(fn (Conference $c) => HtmlPage::clean($c->getTranslation('title', 'ar', false)) === $title)
                ?? new Conference(['title' => ['ar' => $title], 'is_published' => true]);
            $pending = $pending->reject(fn (Conference $c) => $c->is($conference));
            $matches[] = [$row, $conference, $conference->slug];

            if ($conference->exists) {
                $conference->slug = "tmp-{$row['id']}-".Str::random(6);
                $conference->saveQuietly();
            }
        }

        foreach ($matches as [$row, $conference, $oldSlug]) {
            $slug = "conference-{$row['id']}";

            if ($oldSlug && $oldSlug !== $slug) {
                foreach (['', '/en'] as $prefix) {
                    Redirect::updateOrCreate(['site' => Site::Ksaac, 'from_path' => "{$prefix}/events/{$oldSlug}"], ['to_url' => "{$prefix}/events/{$slug}", 'status_code' => 301, 'is_active' => true]);
                }
            }

            $conference->slug = $slug;
            if ($en = self::english(HtmlPage::clean($row['txt_name_en']))) {
                $conference->setTranslation('title', 'en', $en);
            }
            $conference->save();

            $this->attachOnce($conference, 'image', $row['_imgs'][0] ?? null);
            $this->count('conferences (admin)');
        }
    }

    /** Old home slides are pictures with the words drawn in; they come in switched off for editors to opt in. */
    private function sliders(): void
    {
        foreach ($this->dump('sliders') as $row) {
            $image = $this->legacyUrl($row['_imgs'][0] ?? null);

            if (! $image) {
                continue;
            }

            $slide = HeroSlide::where('site', Site::Ksaac)->get()->first(fn (HeroSlide $s) => $s->getFirstMedia('image')?->getCustomProperty('source') === $image)
                ?? HeroSlide::create(['site' => Site::Ksaac, 'title' => ['ar' => ''], 'is_active' => false, 'sort' => 100 + (int) $row['id']]);

            $this->attach($slide, 'image', $image);
            $this->attachOnce($slide, 'image_en', $row['_imgs'][1] ?? null);
            $this->count('hero slides');
        }
    }

    /** Old "name - role" entries of the Board section; existing members (matched on the name) only get the old order. */
    private function board(): void
    {
        foreach ($this->dump('about_items') as $row) {
            if ((string) $row['cat'] !== '1') {
                continue;
            }

            [$name, $position] = array_pad(array_map(HtmlPage::clean(...), preg_split('/\s+[-ـ]\s+/u', $row['txt_name_ar'], 2)), 2, null);
            $key = self::personKey($name);

            if ($key === '') {
                continue;
            }

            $member = BoardMember::all()->first(function (BoardMember $m) use ($key) {
                $other = self::personKey($m->getTranslation('name', 'ar', false));

                return $other !== '' && (str_contains($other, $key) || str_contains($key, $other));
            });

            // Existing members keep their order: the old sort numbers (chairman 10, others 0 or 2) do not rank them.
            if (! $member) {
                BoardMember::create(['name' => ['ar' => $name], 'position' => array_filter(['ar' => $position]), 'sort' => (int) $row['txt_sort'], 'is_active' => true]);
            }

            $this->count('board members');
        }
    }

    /** Book orders from the old publication page ("subscriptions" in the old admin); bots and empty rows are skipped. */
    private function purchases(): void
    {
        foreach ($this->dump('sub_details') as $row) {
            $f = fn (string $field) => HtmlPage::clean($row['f']["DataList1_Register_{$field}Label_0"] ?? '');
            $name = $f('Name');
            $email = mb_strtolower((string) $f('Email'));

            if (Spam::name($name) || Spam::email($email)) {
                $this->count('purchase requests skipped');

                continue;
            }

            $book = (string) $f('Type_Name');
            $date = Carbon::createFromFormat('d/m/Y', (string) $f('Date'))->startOfDay();
            $request = PurchaseRequest::where(['email' => $email, 'book_title' => $book, 'name' => $name])->where('created_at', $date)->first()
                ?? new PurchaseRequest(['email' => $email, 'book_title' => $book, 'name' => $name]);
            $request->fill([
                'publication_id' => Publication::all()->first(fn (Publication $p) => HtmlPage::clean($p->getTranslation('title', 'ar', false)) === $book)?->id,
                'phone' => Str::limit((string) $f('Phone'), 40, ''),
                'address' => Str::limit((string) $f('Address'), 300, ''),
                'message' => $f('Email0'),
                'locale' => 'ar',
                // Answered by email at the time; keep them out of the open queue.
                'handled_at' => $date,
            ]);
            $request->created_at = $date;
            $request->save();
            $this->count('purchase requests');
        }
    }

    private function newsletter(): void
    {
        foreach ($this->dump('emails') as [$date, $email]) {
            $email = mb_strtolower(trim($email));

            if (Spam::email($email)) {
                $this->count('newsletter skipped');

                continue;
            }

            $subscriber = NewsletterSubscriber::firstOrNew(['site' => Site::Ksaac, 'email' => $email]);
            $subscriber->locale ??= 'ar';
            $subscriber->created_at ??= Carbon::createFromFormat('n/j/Y', $date)->startOfDay();
            $subscriber->save();
            $this->count('newsletter');
        }
    }

    /** 341 publishers (exact duplicates merged) and the catalogue list, which shows only subject, author and title. */
    private function library(): void
    {
        foreach (collect($this->dump('publishers', 'ksaac_publishers.json'))->map(fn ($p) => [(int) $p[0], HtmlPage::clean($p[1])])->sortBy(0)->unique(1) as [$id, $name]) {
            LibraryPublisher::updateOrCreate(['legacy_id' => $id], ['name' => $name]);
            $this->count('library publishers');
        }

        // Row 0 is the grid header; the list has no ids, so the row number is the match key.
        foreach (array_slice($this->dump('library'), 1) as $i => [$subject, $author, $title]) {
            if (! ($title = HtmlPage::clean($title))) {
                continue;
            }

            $item = LibraryItem::firstOrNew(['legacy_id' => $i + 1])->fill(['title' => ['ar' => $title]]);
            self::setTranslations($item, 'author', array_filter(['ar' => HtmlPage::clean($author)]));
            self::setTranslations($item, 'subject', array_filter(['ar' => HtmlPage::clean($subject)]));
            $item->save();
            $this->count('library items');
        }
    }

    /** Read totals from the old statistics pages, matched on the Arabic title. */
    private function views(): void
    {
        foreach (['stats_pub_totals' => Publication::class, 'stats_proj_totals' => Project::class] as $key => $model) {
            $byTitle = $model::all()->keyBy(fn ($record) => HtmlPage::clean($record->getTranslation('title', 'ar', false)));

            foreach ($this->dump($key) as [$title, $views]) {
                if ($record = $byTitle->get(HtmlPage::clean($title))) {
                    $record->update(['views' => (int) $views]);
                    $this->count('view totals');
                }
            }
        }
    }

    /** Old addresses (Publication_Details.aspx?id=124, …) to the new pages, Arabic and English. */
    private function redirects(): void
    {
        $map = collect([
            'default.aspx' => '/',
            'publications.aspx' => '/publications',
            'projects.aspx' => '/projects',
            'activities.aspx' => '/events',
            'stories.aspx' => '/kids',
            'about.aspx' => '/about',
            'contact.aspx' => '/contact',
            'library.aspx' => '/library',
            'aboutdetails.aspx?id=1' => '/board',
            'aboutdetails.aspx?id=3' => '/about',
            'aboutdetails.aspx?id=4' => '/assembly',
        ]);

        foreach (['publication' => ['Publication_Details', 'publications'], 'news' => ['News_Details', 'news'], 'project' => ['Projects_Details', 'projects']] as $prefix => [$page, $path]) {
            foreach ($this->dump($prefix === 'publication' ? 'publications' : ($prefix === 'project' ? 'projects' : 'news')) as $row) {
                $map["{$page}.aspx?id={$row['id']}"] = "/{$path}/{$prefix}-{$row['id']}";
            }
        }

        foreach ($this->dump('pub_cats') as $row) {
            $map["Publications_Cat.aspx?id={$row['id']}"] = "/publications?category=category-{$row['id']}";
        }

        // Unpublished books (private ones, until the login gate exists) send their old address to the category list.
        foreach ($this->dump('publications') as $row) {
            if (Publication::where('slug', "publication-{$row['id']}")->where('is_published', false)->exists()) {
                $map["Publication_Details.aspx?id={$row['id']}"] = "/publications?category=category-{$row['cat']}";
            }
        }

        foreach ($this->dump('stories') as $row) {
            if ($slug = KidsStory::where('title->ar', HtmlPage::clean($row['txt_name_ar']))->value('slug')) {
                $map["Story_Details.aspx?id={$row['id']}"] = "/kids/{$slug}";
            }
        }

        foreach ($map as $from => $to) {
            [$file, $query] = array_pad(explode('?', $from, 2), 2, null);
            $en = preg_replace('/\.aspx$/i', '_en.aspx', $file).($query ? "?{$query}" : '');

            foreach ([$from => $to, $en => '/en'.rtrim($to, '/')] as $old => $new) {
                Redirect::updateOrCreate(['site' => Site::Ksaac, 'from_path' => Redirect::normalize($old)], ['to_url' => $new, 'status_code' => 301, 'is_active' => true]);
                $this->count('redirects');
            }
        }
    }

    /** Attach only while the collection is empty: the crawl may have stored the same file under another URL form. */
    private function attachOnce(HasMedia $model, string $collection, ?string $path): void
    {
        if ($model->getMedia($collection)->isEmpty()) {
            $this->attach($model, $collection, $this->legacyUrl($path));
        }
    }

    private function legacyUrl(?string $path): ?string
    {
        return $path ? $this->base().'/'.ltrim($path, '/') : null;
    }

    /** Set a translatable column; no values stores NULL (assigning null would store {"en":null}). */
    private static function setTranslations(Model $model, string $key, array $values): void
    {
        $values
            ? $model->setAttribute($key, $values)
            : $model->setRawAttributes([$key => null] + $model->getAttributes());
    }

    /** "2 د.ك كويتيا أو ما يعادله" → 2.000, "250 فلس" → 0.250; null when no number. */
    public static function price(?string $text): ?float
    {
        if (! preg_match('/\d+(?:\.\d+)?/', (string) $text, $m)) {
            return null;
        }

        return str_contains((string) $text, 'فلس') ? $m[0] / 1000 : (float) $m[0];
    }

    /** Name without titles, spaces and letter variants, for matching "السيد ضرار يوسف الغانم" to "ضرار يوسف الغانم". */
    private static function personKey(?string $name): string
    {
        $name = preg_replace('/(?:أ\.د\.|د\.|الدكتور|السيد|\/)/u', '', (string) $name);

        return preg_replace(['/[أإآ]/u', '/ة/u', '/ى/u', '/\s+/u'], ['ا', 'ه', 'ي', ''], $name);
    }
}
