<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** jac-kw.org home page copy (About block, researchers band, board intro), editable in JAC → Website settings → Home page. Defaults = the approved design text. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('jac.home_about_kicker', ['ar' => 'عن المجلة', 'en' => 'About the Journal']);
        $this->migrator->add('jac.home_about_title', ['ar' => 'مجلة علمية بحثية فصلية محكّمة', 'en' => 'A quarterly peer-reviewed research journal']);
        $this->migrator->add('jac.home_about_body', [
            'ar' => 'إن مجلة الطفولة العربية مجلة علمية بحثية فصلية محكّمة، تقدّم للقارئ المهتم بمجال الطفولة العربية رافداً معرفياً لكل ما يخص الطفولة من خلال دراسات وبحوث علمية رصينة وقراءات عامة يستفيد منها المختصون والمهتمون. وتبرز المجلة نشاطات الجمعية ومشاريعها العلمية والتربوية، والجديد من البحوث العلمية والدراسات التربوية داخل الوطن العربي وخارجه.',
            'en' => 'The Journal of Arab Children is a quarterly, peer-reviewed scientific research journal offering readers interested in Arab childhood a rich source of knowledge, through rigorous studies, research and general readings for specialists and the wider public. It also highlights the Society’s scientific and educational projects and new research from within the Arab world and beyond.',
        ]);
        // One aim per line.
        $this->migrator->add('jac.home_about_aims', [
            'ar' => implode("\n", [
                'نشر البحوث والدراسات المتخصصة في الطفولة العربية',
                'دراسة أثر البحوث والألعاب التربوية في عالم الطفل',
                'الخدمات الاجتماعية والطبية والرعاية للأطفال',
                'التعريف بالجديد من كتب أدب الأطفال',
                'أخبار الطفولة في الوطن العربي والعالم',
                'إعلام الطفل: المسرح والبرامج ومجلات الأطفال',
            ]),
            'en' => implode("\n", [
                'Specialised research and studies on Arab childhood',
                'The impact of research and educational games on children',
                'Social and medical services and care for children',
                'New books in children’s literature',
                'Childhood news in the Arab world and beyond',
                'Children’s media: theatre, programmes and magazines',
            ]),
        ]);
        $this->migrator->add('jac.home_about_badge', ['ar' => 'تصدر المجلة بدعم مالي من', 'en' => 'Published with financial support from the']);
        $this->migrator->add('jac.home_about_sponsor', ['ar' => 'مؤسسة الكويت للتقدم العلمي', 'en' => 'Kuwait Foundation for the Advancement of Sciences']);
        $this->migrator->add('jac.home_about_image');

        $this->migrator->add('jac.home_researchers_kicker', ['ar' => 'للباحثين', 'en' => 'For Researchers']);
        $this->migrator->add('jac.home_researchers_title', ['ar' => 'انشر بحثك في مجلة الطفولة العربية', 'en' => 'Publish your research in the Journal of Arab Children']);
        $this->migrator->add('jac.home_researchers_body', [
            'ar' => 'تسترعي الجمعية عناية الباحثين العرب إلى أن المجلة تنتهج خطة إصدار تقوم على «ملف العدد»، إذ يتناول كل عدد محوراً من قضايا الطفولة إلى جانب البحوث المحكّمة.',
            'en' => 'The Society invites Arab researchers to note that the journal follows an “issue theme” plan: each issue focuses on one childhood topic alongside its peer-reviewed research.',
        ]);
        $this->migrator->add('jac.home_researchers_video_url', 'https://www.youtube.com/watch?v=VfgMryYXeo8');

        $this->migrator->add('jac.home_board_intro', [
            'ar' => 'يشرف على المجلة مجلس أمناء برئاسة الدكتورة سعاد الصباح، وهيئة استشارية وهيئة تحرير من نخبة الأكاديميين.',
            'en' => 'The journal is overseen by a Board of Trustees chaired by Dr. Souad Al-Sabah, with an Advisory Board and an Editorial Board of distinguished academics.',
        ]);
    }
};
