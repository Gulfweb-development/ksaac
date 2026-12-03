<?php

namespace App\Console\Commands;

use App\Support\Seo\Seo;
use Illuminate\Console\Command;

/** Recalculates every SEO score (and creates missing SEO rows), e.g. after importing content or changing the title template. */
class RefreshSeoScores extends Command
{
    protected $signature = 'seo:refresh';

    protected $description = 'Recalculate the SEO score of every content record';

    public function handle(): int
    {
        foreach (array_keys(Seo::MODELS) as $model) {
            $count = 0;
            $model::query()->with('seo')->chunkById(200, function ($records) use (&$count) {
                foreach ($records as $record) {
                    ($record->seo ?? $record->seo()->make())->save(); // saving recalculates the score
                    $count++;
                }
            });
            $this->line(class_basename($model).": {$count}");
        }

        return self::SUCCESS;
    }
}
