<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\View;

/**
 * Public home page.
 * shortcut: content is static (from the approved design); replace each list with its model query
 * (Publication, News, Conference, KidsStory, Partner) in the dynamic pass — the view does not change.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.home', [
            'books' => $this->books(),
            'news' => $this->news(),
            'stories' => $this->stories(),
            'partners' => $this->partners(),
        ]);
    }

    private function books(): array
    {
        $books = [
            [67, 'war-to-peace.jpg', '#1B5FAA', 304, 438, 'From a Culture of War to a Culture of Peace', 'Kuwait Society for the Advancement of Arab Children', 'Cover: From a Culture of War to a Culture of Peace'],
            [131, 'image-justice.jpg', '#E8F3FB', 300, 350, 'Image Justice in Stories for Children with Special Needs', 'Prof. Ali Ashour Al-Jaafer', 'Cover: Image Justice in Stories for Children with Special Needs'],
            [133, 'measurement-evaluation.png', '#0F2A4A', 227, 296, 'Educational and Psychological Measurement, Evaluation and Statistics', 'Prof. Noman Mohammed Saleh Al-Musawi', 'Cover: Educational and Psychological Measurement, Evaluation and Statistics'],
            [130, 'play-adjustment.png', '#FCE7BF', 346, 522, 'Play and Psychosocial Adjustment', 'Fadia Hoteit', 'Cover: Play and Psychosocial Adjustment'],
            [100, 'gifted-child.jpg', '#1C78B8', 377, 570, 'Guiding the Gifted Child', 'James T. Webb', 'Cover: Guiding the Gifted Child'],
            [99, 'first-three-years.jpg', '#DCEFF9', 311, 408, 'The First Three Years of Life', 'Burton L. White, translated by Dr. Bader Al-Omar', 'Cover: The First Three Years of Life'],
            [101, 'happy-event.jpg', '#16466F', 325, 452, 'While Waiting: A Prenatal Guidebook', 'Dr. George Verrilli, Anne Marie Mueser', 'Cover: While Waiting'],
            [96, 'palestinian-child.jpg', '#F4F9FD', 246, 361, 'The Palestinian Child in the West Bank and Gaza Strip', 'Edited by Dr. Ahmed Bakr', 'Cover: The Palestinian Child in the West Bank and Gaza Strip'],
        ];

        return array_map(fn ($b) => [
            'url' => localized_url('publications/'.$b[0]),
            'image' => $this->image('books/'.$b[1]),
            'bg' => $b[2],
            'width' => $b[3],
            'height' => $b[4],
            'title' => __($b[5]),
            'author' => __($b[6]),
            'alt' => __($b[7]),
        ], $books);
    }

    private function news(): array
    {
        $news = [
            [11, 'shamaa-honoring-2024.jpg', 'center 25%', 442, 638, '3 September 2024', 'Beirut', 'Dinner honouring Dr. Hassan Al-Ebraheem (Shamaa)', 'Ceremony honouring Dr. Hassan Al-Ebraheem'],
            [4, 'emir-honors-2017.jpg', 'center', 650, 476, '6 March 2017', 'Kuwait', "His Highness the Amir honours Dr. Hassan Al-Ebraheem at the university's golden jubilee", 'His Highness the Amir honours Dr. Hassan Al-Ebraheem'],
            [10, 'emir-meeting-2014.png', 'center', 177, 136, '20 May 2014', 'Kuwait', 'Meeting with His Highness the Amir', "The Society's delegation meeting His Highness the Amir"],
        ];

        return array_map(fn ($n) => [
            'url' => localized_url('news/'.$n[0]),
            'image' => $this->image('news/'.$n[1]),
            'position' => $n[2],
            'width' => $n[3],
            'height' => $n[4],
            'date' => __($n[5]),
            'place' => __($n[6]),
            'title' => __($n[7]),
            'alt' => __($n[8]),
        ], $news);
    }

    private function stories(): array
    {
        $stories = [
            ['grandma-dalal', '#FFE6B8', 'Grandma Dalal and the Toys', 'Cover: Grandma Dalal and the Toys'],
            ['grandpa-saleh', '#D8EEFA', 'Grandpa Saleh and the Pearl-Diving Days', 'Cover: Grandpa Saleh and the Pearl-Diving Days'],
            ['hendooma', '#E3F3E6', 'Hendouma the Snake', 'Cover: Hendouma the Snake'],
        ];

        return array_map(fn ($s) => [
            'url' => localized_url('kids/'.$s[0]),
            'image' => $this->image('stories/'.$s[0].'.png'),
            'bg' => $s[1],
            'title' => __($s[2]),
            'alt' => __($s[3]),
        ], $stories);
    }

    private function partners(): array
    {
        $partners = [
            ['moe.png', 889, 'Ministry of Education — State of Kuwait'],
            ['ku.png', 771, 'Kuwait University'],
            ['sba.png', 654, 'Sharjah Book Authority'],
            ['ipa.png', 576, 'International Publishers Association'],
            ['ibby.png', 1029, 'International Board on Books for Young People (IBBY)'],
            ['shamaa.png', 717, 'Arab Educational Information Network (Shamaa)'],
            ['reggio.png', 805, 'Reggio Children — Reggio Emilia'],
            ['jac.png', 588, 'Journal of Arab Children'],
        ];

        return array_map(fn ($p) => [
            'image' => $this->image('partners/'.$p[0]),
            'width' => $p[1],
            'name' => __($p[2]),
        ], $partners);
    }

    private function image(string $path): string
    {
        return Vite::asset('resources/images/site/'.$path);
    }
}
