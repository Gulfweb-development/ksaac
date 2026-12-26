<?php

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeProject(string $slug, array $attributes = []): Project
{
    return Project::create([
        'title' => ['ar' => "مشروع {$slug}", 'en' => "Project {$slug}"],
        'slug' => $slug,
        'is_published' => true,
        ...$attributes,
    ]);
}

it('lists published projects in both languages, undated ones last', function () {
    makeProject('study', ['started_on' => '1990-01-01', 'summary' => ['ar' => 'ملخص الدراسة', 'en' => 'Study summary']]);
    makeProject('scale', ['started_on' => '1985-01-01', 'body' => ['ar' => '<p>نص &amp; المقياس</p>']]);
    makeProject('archive');
    makeProject('draft', ['is_published' => false]);

    $this->get('/projects')->assertOk()
        ->assertSeeInOrder(['مشروع study', 'ملخص الدراسة', 'مشروع scale', 'نص &amp; المقياس', 'مشروع archive'], false)
        ->assertSee(['عرض 3 مشاريع', 'href="'.url('projects/study').'"'], false)
        ->assertDontSee('مشروع draft');

    $this->get('/en/projects')->assertOk()
        ->assertSee(['Project study', 'Study summary', 'href="'.url('en/projects/study').'"'], false)
        ->assertDontSee('Project draft');
});

it('searches by title or summary and sorts', function () {
    makeProject('old', ['started_on' => '1985-01-01', 'title' => ['ar' => 'ب دراسة قديمة', 'en' => 'Beta study'], 'summary' => ['en' => 'Lebanon survey']]);
    makeProject('new', ['started_on' => '2010-01-01', 'title' => ['ar' => 'أ مقياس جديد', 'en' => 'Alpha scale']]);
    makeProject('undated', ['title' => ['ar' => 'ج هيئة', 'en' => 'Gamma board']]);

    $this->get('/en/projects?q=lebanon')->assertOk()->assertSee(['Beta study', 'Clear search'])->assertDontSee('Alpha scale');
    $this->get('/projects?q='.urlencode('دراسه قديمه'))->assertOk()->assertSee('ب دراسة قديمة')->assertDontSee('أ مقياس جديد');

    $this->get('/en/projects')->assertSeeInOrder(['Alpha scale', 'Beta study', 'Gamma board']);
    $this->get('/en/projects?sort=oldest')->assertSeeInOrder(['Beta study', 'Alpha scale', 'Gamma board']);
    $this->get('/en/projects?sort=title')->assertSeeInOrder(['Alpha scale', 'Beta study', 'Gamma board']);

    $this->get('/en/projects?q=nothing-matches')->assertOk()->assertSee(['No matching projects', 'Show all projects']);
});

it('shows a project with its facts and other projects, 404 for hidden or unknown', function () {
    makeProject('study', [
        'started_on' => '1985-03-01',
        'body' => ['ar' => '<p>عن المشروع</p><script>alert(1)</script>', 'en' => '<p>About the project</p>'],
    ]);
    makeProject('other', ['started_on' => '1990-01-01']);
    makeProject('draft', ['is_published' => false]);

    $this->get('/projects/study')->assertOk()
        ->assertSee(['مشروع study', 'عن المشروع', 'بدأ عام', '1985', 'مشروع other'])
        ->assertDontSee(['<script>alert(1)</script>', 'مشروع draft'], false);

    $this->get('/en/projects/study')->assertOk()
        ->assertSee(['Project study', 'About the project', 'Started', 'Project other', 'All projects']);

    $this->get('/projects/draft')->assertNotFound();
    $this->get('/en/projects/missing')->assertNotFound();
});
