<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\SitemapGenerator;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate sitemap XML file';

    public function handle()
    {
        $this->info('Generating sitemap...');

        SitemapGenerator::create(url('/'))
            ->configureCrawler(function ($crawler) {
                $crawler->ignoreRobots();             // ignore robots.txt
                $crawler->setMaximumDepth(5);         // limit depth
                $crawler->setConcurrency(3);          // speed up
                $crawler->setParseableMimeTypes([
                    'text/html',
                    'text/plain',
                ]);
            })
            ->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemap Generated Successfully.');
    }
}
