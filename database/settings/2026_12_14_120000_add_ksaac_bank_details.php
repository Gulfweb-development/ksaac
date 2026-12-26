<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Bank transfer details shown on the purchase page (admin → Website settings → Bank transfer). Defaults from the approved design. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ksaac.bank_holder', ['ar' => 'الجمعية الكويتية لتقدم الطفولة العربية', 'en' => 'Kuwait Society for Advancement of Arab Children']);
        $this->migrator->add('ksaac.bank_name', ['ar' => 'البنك التجاري الكويتي — الفرع الرئيسي', 'en' => 'Commercial Bank of Kuwait — Main Office']);
        $this->migrator->add('ksaac.bank_swift', 'COMBKWKW');
        $this->migrator->add('ksaac.bank_accounts', [
            ['currency' => ['ar' => 'الحساب بالدينار الكويتي', 'en' => 'Kuwaiti dinar account'], 'account_number' => '0396922100414012', 'iban' => 'KW27 COMB 0000 0103 9692 2100 4140 12'],
            ['currency' => ['ar' => 'الحساب بالدولار الأمريكي', 'en' => 'US dollar account'], 'account_number' => '0396922100840013', 'iban' => 'KW66 COMB 0000 0103 9692 2100 8400 13'],
        ]);
    }
};
