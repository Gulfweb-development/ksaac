<?php

namespace App\Services\Import;

use App\Enums\ArticleType;
use App\Enums\EditorialGroup;
use App\Enums\Site;
use App\Enums\SubmissionStatus;
use App\Models\Article;
use App\Models\EditorialMember;
use App\Models\HeroSlide;
use App\Models\Issue;
use App\Models\JournalNews;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Submission;
use App\Models\User;
use App\Models\Volume;
use App\Support\Import\HtmlPage;
use App\Support\Import\Spam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Throwable;

/**
 * Second pass for jac-kw.org from the old admin, captured as JSON (storage/app/private/import/jac_admin_dump.json,
 * git-ignored: it holds authors' names, phones, emails and bank details). Each record is {id, label, f: {form fields}}.
 * Run after the crawl steps; every step is safe to re-run.
 */
trait ImportsJacAdminDump
{
    private ?array $dump = null;

    protected function adminSteps(): array
    {
        return [
            'admin' => fn () => $this->adminIssues(),
            'articles' => fn () => $this->articles(),
            'editorial' => fn () => $this->editorial(),
            'admin-pages' => fn () => $this->adminPages(),
            'sliders' => fn () => $this->sliders(),
            'newsletter' => fn () => $this->newsletter(),
            'submissions' => fn () => $this->submissions(),
        ];
    }

    private function dump(string $key): array
    {
        if ($this->dump === null) {
            $path = 'import/jac_admin_dump.json';
            $this->dump = Storage::disk('local')->exists($path) ? json_decode(Storage::disk('local')->get($path), true, flags: JSON_THROW_ON_ERROR) : [];
            $this->dump || $this->client->problems[] = "Missing storage/app/private/{$path}; admin steps skipped.";
        }

        return $this->dump[$key] ?? [];
    }

    /** Old issue id => issue number. Issue 105 is listed twice (old ids 120 and 121); the one with articles wins. */
    private function issueNumbers(): array
    {
        $articles = collect($this->dump('articles'))->countBy('issue');

        return collect($this->dump('issues'))
            ->sortByDesc(fn ($row) => $articles[$row['id']] ?? 0)
            ->unique(fn ($row) => (int) $row['f']['txt_sort'])
            ->mapWithKeys(fn ($row) => [$row['id'] => (int) $row['f']['txt_sort']])
            ->all();
    }

    /** Issue numbers from the admin sort field (the crawl parses Arabic words), dates, covers and PDFs. */
    private function adminIssues(): void
    {
        $volumes = [];

        foreach ($this->dump('volumes') as $row) {
            $number = (int) $row['f']['txt_sort'];
            $volumes[$row['id']] = Volume::firstOrCreate(['number' => $number], ['title' => ['ar' => HtmlPage::clean($row['f']['txt_name_ar']), 'en' => "Volume {$number}"]]);
        }

        $numbers = $this->issueNumbers();

        foreach ($this->dump('issues') as $row) {
            $number = $numbers[$row['id']] ?? null;

            if ($number === null || ! isset($volumes[$row['cat']])) {
                $this->client->problems[] = "Old issue {$row['id']} ({$row['label']}) skipped: its number {$row['f']['txt_sort']} belongs to another issue.";

                continue;
            }

            $f = $row['f'];
            $issue = Issue::firstOrNew(['number' => $number]);
            $issue->exists || $issue->fill(['title' => ['ar' => HtmlPage::clean($f['txt_name_ar']), 'en' => "Issue {$number}"], 'is_published' => true]);
            $issue->fill(['volume_id' => $volumes[$row['cat']]->id, 'published_on' => self::monthYear($f['cmb_year_en']) ?? $issue->published_on])->save();

            // Upload slots: cover ar, cover en, PDF ar, PDF en; some covers were uploaded as PDFs.
            [$coverAr, $coverEn, $pdfAr, $pdfEn] = array_pad($f['_files'] ?? [], 4, null);
            $this->attachOnce($issue, 'cover', collect([$coverAr, $coverEn])->first(fn ($p) => $p && preg_match('/\.(jpe?g|png|gif)$/i', $p)));

            if ($this->withPdfs) {
                $this->attachOnce($issue, 'file', collect([$pdfAr, $pdfEn, $coverAr])->first(fn ($p) => $p && str_ends_with(strtolower($p), '.pdf')));
            }

            $this->count('issues (admin)');
        }

        foreach (Volume::whereNull('year')->get() as $volume) {
            ($first = $volume->issues()->min('published_on')) && $volume->update(['year' => Carbon::parse($first)->year]);
        }
    }

    private function articles(): void
    {
        $numbers = $this->issueNumbers();
        $issues = Issue::pluck('id', 'number');
        $sort = [];

        foreach ($this->dump('articles') as $row) {
            $f = $row['f'];
            $issueId = $issues[$numbers[$row['issue']] ?? null] ?? null;

            if (! $issueId) {
                $this->client->problems[] = "Article {$row['id']} skipped: issue {$row['issueLabel']} was not imported.";

                continue;
            }

            $titleAr = HtmlPage::clean($f['txt_name_ar']);
            $article = Article::firstOrNew(['slug' => "article-{$row['id']}"]);
            $article->fill([
                'issue_id' => $issueId,
                'type' => $article->type ?? ArticleType::Article,
                'language' => preg_match('/\p{Arabic}/u', (string) $titleAr) ? 'ar' : 'en',
                'title' => self::both($titleAr, HtmlPage::clean($f['txt_name_en'])),
                'authors' => self::authors($f['txt_auter_ar'], $f['txt_auter_en']),
                // The old admin holds 0 or negative typos (-35) where no page was entered.
                'page_from' => $from = max(0, (int) $f['asp_from']) ?: null,
                // 13 old ranges end before they start (38–10); keep the start page only.
                'page_to' => ($to = max(0, (int) $f['asp_to'])) > ($from ?? 0) ? $to : null,
                'is_published' => true,
                'sort' => $sort[$issueId] = ($sort[$issueId] ?? 0) + 1,
            ]);
            self::setTranslations($article, 'abstract', self::both($this->rich($f['desc_ar'] ?? null, $this->base()), $this->rich($f['desc_en'] ?? null, $this->base())));
            $article->save();

            if ($this->withPdfs) {
                $this->attachOnce($article, 'file', $f['_files'][0] ?? null);
            }

            $this->count('articles');
        }
    }

    /** "د. حسن الابراهيم - رئيس هيئة التحرير *** انتقل الى رحمة الله تعالى بتاريخ 2014/12/1" → name, role, deceased. */
    private function editorial(): void
    {
        $groups = ['1' => EditorialGroup::Trustees, '2' => EditorialGroup::Advisory, '3' => EditorialGroup::Editorial];

        foreach ($this->dump('org_members') as $row) {
            $parsed = self::member($row['f']['txt_name_ar']);
            $en = self::member(str_replace('\\', '', (string) $row['f']['txt_name_en']));
            // The seeded members follow the old order; they keep their cleaned names and only gain what is missing.
            $member = EditorialMember::firstOrNew(['group' => $groups[$row['cat']], 'sort' => (int) $row['f']['txt_sort']]);
            $member->exists || $member->fill(['name' => ['ar' => $parsed['name']], 'is_active' => true]);
            $member->name = self::both($member->getTranslation('name', 'ar', false), $member->getTranslation('name', 'en', false) ?: $en['name']);
            self::setTranslations($member, 'role', self::both(
                $member->getTranslation('role', 'ar', false) ?: $parsed['role'],
                $member->getTranslation('role', 'en', false) ?: $en['role'],
            ));
            $member->is_deceased = $member->is_deceased || $parsed['deceased'];
            $member->deceased_on ??= $parsed['deceased_on'];
            $member->save();
            $this->count('editorial members');
        }
    }

    /** English bodies for the crawled pages, and the contact page the crawl does not cover. */
    private function adminPages(): void
    {
        $rules = collect($this->dump('section_details'))->sortBy(fn ($row) => (int) ($row['f']['txt_sort'] ?? 0));
        $join = fn (string $lang) => $rules->map(fn ($row) => $row['f']["desc_{$lang}"] ?? '')->filter(fn ($html) => trim(strip_tags($html)) !== '')->implode("\n");
        $pages = [
            'about' => [$this->dump('single_Add_About'), 'عن المجلة', 'About the journal'],
            'call-for-papers' => [$this->dump('single_Add_Send_Research'), 'إرسال بحوث للنشر', 'Call for papers'],
            'contact' => [$this->dump('single_Add_Contact'), 'اتصل بنا', 'Contact us'],
            'publishing-rules' => [['desc_ar' => $join('ar'), 'desc_en' => $join('en')], 'قواعد النشر', 'Publishing rules'],
        ];

        foreach ($pages as $slug => [$f, $ar, $en]) {
            if (! $f) {
                continue;
            }

            $page = Page::firstOrNew(['site' => Site::Jac, 'slug' => $slug]);
            $page->exists || $page->fill(['title' => ['ar' => $ar, 'en' => $en], 'is_published' => true]);
            // The crawl's Arabic body stays; the admin fills what is missing.
            self::setTranslations($page, 'content', array_filter([
                'ar' => $page->getTranslation('content', 'ar', false) ?: $this->rich($f['desc_ar'] ?? null, $this->base()),
                'en' => self::english($this->rich($f['desc_en'] ?? null, $this->base())),
            ]));
            $page->save();
            $this->count('pages (admin)');
        }

        foreach ($this->dump('news') as $row) {
            $news = JournalNews::firstOrNew(['slug' => "news-{$row['id']}"]);
            $news->exists || $news->fill(['title' => ['ar' => HtmlPage::clean($row['f']['txt_name_ar'])], 'body' => ['ar' => $this->rich($row['f']['desc_ar'] ?? null, $this->base())], 'is_published' => true]);
            $news->title = self::both($news->getTranslation('title', 'ar', false), HtmlPage::clean($row['f']['txt_name_en']));
            self::setTranslations($news, 'excerpt', self::both(HtmlPage::clean($row['f']['txt_desc_ar']), HtmlPage::clean($row['f']['txt_desc_en'])));
            // The crawl copied the Arabic body into both languages.
            self::setTranslations($news, 'body', self::both($news->getTranslation('body', 'ar', false), $this->rich($row['f']['desc_en'] ?? null, $this->base())));
            // No date field in the old admin; take the first date written in the text.
            $news->published_at ??= self::arabicDate(strip_tags($news->getTranslation('title', 'ar', false).' '.$row['f']['txt_desc_ar'].' '.$news->getTranslation('body', 'ar', false)));
            $news->save();
            $this->attachOnce($news, 'image', $row['f']['_imgs'][0] ?? null);
            $this->count('news (admin)');
        }
    }

    /** Old home slides are pictures with the words drawn in; they come in switched off for editors to opt in. */
    private function sliders(): void
    {
        foreach ($this->dump('sliders') as $row) {
            $image = $this->legacyUrl($row['f']['_imgs'][0] ?? null);

            if (! $image) {
                continue;
            }

            $slide = HeroSlide::where('site', Site::Jac)->get()->first(fn (HeroSlide $s) => $s->getFirstMedia('image')?->getCustomProperty('source') === $image)
                ?? HeroSlide::create(['site' => Site::Jac, 'title' => ['ar' => ''], 'is_active' => false, 'sort' => 100 + (int) $row['id']]);

            $this->attach($slide, 'image', $image);
            $this->attachOnce($slide, 'image_en', $row['f']['_imgs'][1] ?? null);
            $this->count('hero slides');
        }
    }

    private function newsletter(): void
    {
        foreach ($this->dump('newsletter')['rows'] ?? [] as [$date, $email]) {
            $email = mb_strtolower(trim($email));

            // The journal's own mailboxes signed up while testing the form.
            if (Spam::email($email) || str_ends_with($email, '@jac-kw.org')) {
                NewsletterSubscriber::where(['site' => Site::Jac, 'email' => $email])->delete();
                $this->count('newsletter skipped');

                continue;
            }

            $subscriber = NewsletterSubscriber::firstOrNew(['site' => Site::Jac, 'email' => $email]);
            $subscriber->locale ??= 'ar';
            $subscriber->created_at ??= Carbon::createFromFormat('n/j/Y', $date)->startOfDay();
            $subscriber->save();
            $this->count('newsletter');
        }
    }

    /**
     * Research sent through the old form, as an archive. The old review workflow was almost never used, so submissions
     * from before 2025 that have no decision are closed as withdrawn. Each author gets a user account (no usable
     * password; they can reset it). Bank details, degree, address and old logins are not imported.
     */
    private function submissions(): void
    {
        foreach ($this->dump('research') as $row) {
            $f = $row['f'];
            $date = Carbon::createFromFormat('d/m/Y', $f['Dt'])->startOfDay();
            $email = mb_strtolower(trim((string) $f['Email']));
            $user = filter_var($email, FILTER_VALIDATE_EMAIL)
                ? User::firstOrCreate(['email' => $email], ['name' => HtmlPage::clean($f['Searcher_Name']) ?? $email, 'mobile' => Str::limit((string) $f['Tel'], 30, ''), 'password' => Str::random(40)])
                : null;
            [$status, $decidedAt] = match (true) {
                (bool) $f['dt15'] => [SubmissionStatus::Accepted, $f['dt15']],
                (bool) ($f['dt11'] ?: $f['dt3']) => [SubmissionStatus::Rejected, $f['dt11'] ?: $f['dt3']],
                $date->year >= 2025 => [SubmissionStatus::Received, null],
                default => [SubmissionStatus::Withdrawn, null],
            };
            $title = HtmlPage::clean($f['Research_Title']) ?? 'Untitled';

            $submission = Submission::firstOrNew(['reference' => "JAC-{$row['id']}"]);
            $submission->fill([
                'user_id' => $user?->id,
                'title' => Str::limit($title, 497),
                'language' => preg_match('/\p{Arabic}/u', $title) ? 'ar' : 'en',
                // Some authors pasted the whole paper; MySQL text holds 65,535 bytes.
                'abstract' => mb_strcut(trim((string) $f['Research_Desc']), 0, 65000) ?: '-',
                'status' => $status,
                'decision_note' => $status === SubmissionStatus::Withdrawn ? 'Imported from the old site; no decision was recorded.' : $submission->decision_note,
                'decided_at' => $decidedAt ? Carbon::createFromFormat('n/j/Y', $decidedAt) : $submission->decided_at,
            ]);
            $submission->created_at = $date;
            $submission->save();

            if ($this->withPdfs) {
                $this->attach($submission, 'manuscript', $this->legacyUrl($f['HyperLink1'] ?? null));

                foreach ($f['revisions'] ?? [] as $revision) {
                    $this->attach($submission, 'attachments', $this->legacyUrl($revision['file']));
                }
            }

            $this->count('submissions');
        }
    }

    /** Set a translatable column; no values stores NULL (assigning null would store {"en":null}). */
    private static function setTranslations(Model $model, string $key, array $values): void
    {
        $values
            ? $model->setAttribute($key, $values)
            : $model->setRawAttributes([$key => null] + $model->getAttributes());
    }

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

    /** "Apr. 1999", "Sept. 2000", "December 2026", "12 / 2001" → first of that month; null when unreadable. */
    public static function monthYear(?string $text): ?Carbon
    {
        if (preg_match('~^\s*(\d{1,2})\s*/\s*(\d{4})~', (string) $text, $m) && $m[1] >= 1 && $m[1] <= 12) {
            return Carbon::create((int) $m[2], (int) $m[1], 1)->startOfDay();
        }

        if (! preg_match('/([A-Za-z]{3})[A-Za-z.]*\s*(\d{4})/', (string) $text, $m)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!M Y', ucfirst(strtolower($m[1])).' '.$m[2]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * One author per name, split on commas, "&", "and" or " - "; English names pair up only when the counts match.
     *
     * @return list<array{name: array<string, string>}>|null
     */
    public static function authors(?string $ar, ?string $en): ?array
    {
        // Separators seen in the old data: "،", ",", "&", "–", " - ", " -Dr.", " and ", " و "; a lone "أ" (title) is dropped.
        $split = fn (?string $s) => array_values(array_filter(
            array_map(HtmlPage::clean(...), preg_split('/\s*[،,&–—]\s*|\s+-\s*|\s+(?:and|و)\s+/u', str_replace('\\', '', (string) $s))),
            fn ($part) => mb_strlen((string) $part) > 2,
        ));
        [$ar, $en] = [$split($ar), $split($en)];

        if (count($ar) !== count($en)) {
            return $ar || $en ? [['name' => array_filter(['ar' => implode('، ', $ar), 'en' => implode(', ', $en)])]] : null;
        }

        return array_map(fn ($a, $e) => ['name' => array_filter(['ar' => $a, 'en' => $e])], $ar, $en) ?: null;
    }

    /** @return array{name: ?string, role: ?string, deceased: bool, deceased_on: ?Carbon} */
    public static function member(?string $raw): array
    {
        $deceased = preg_match('/\*+\s*انتقل\s+الى\s+رحمة\s+الله(?:\s+تعالى)?(?:\s+بتاريخ)?\s*(\d{4})?\/?(\d{1,2})?\/?(\d{1,2})?/u', (string) $raw, $m);
        // "الدكتورة/ سعاد الصباح": drop the slash after the title.
        $text = preg_replace(['/\*+.*$/u', '~\s*/\s*~u'], ['', ' '], (string) $raw);
        [$name, $role] = array_pad(array_map(HtmlPage::clean(...), preg_split('/\s+-\s+/u', $text, 2)), 2, null);

        return [
            'name' => $name,
            'role' => $role,
            'deceased' => (bool) $deceased,
            'deceased_on' => ! empty($m[1]) && ! empty($m[2]) ? Carbon::create((int) $m[1], (int) $m[2], (int) ($m[3] ?? 1) ?: 1) : null,
        ];
    }
}
