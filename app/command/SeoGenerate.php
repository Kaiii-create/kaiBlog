<?php
namespace app\command;

use app\common\service\BaiduPushService;
use app\common\service\SeoStaticService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class SeoGenerate extends Command
{
    protected function configure()
    {
        $this->setName('seo:generate')
            ->setDescription('Generate static sitemap.xml and robots.txt files');
    }

    protected function execute(Input $input, Output $output)
    {
        $paths = SeoStaticService::writeStaticFiles();
        $pushResult = BaiduPushService::submitPendingUrls();

        $output->writeln('generated sitemap: ' . $paths['sitemap']);
        $output->writeln('generated robots: ' . $paths['robots']);
        $output->writeln('baidu push enabled: ' . (($pushResult['enabled'] ?? false) ? 'yes' : 'no'));
        $output->writeln('baidu push pending: ' . (int)($pushResult['pending'] ?? 0));
        $output->writeln('baidu push submitted: ' . (int)($pushResult['submitted'] ?? 0));
        $output->writeln('baidu push message: ' . (string)($pushResult['message'] ?? ''));
    }
}
