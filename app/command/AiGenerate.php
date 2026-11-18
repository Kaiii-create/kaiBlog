<?php
namespace app\command;

use app\common\service\AiSchedulerService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class AiGenerate extends Command
{
    protected function configure()
    {
        $this->setName('ai:generate')
            ->setDescription('AI 自动发文总调度器（兼容旧命令入口）');
    }

    protected function execute(Input $input, Output $output)
    {
        $stats = AiSchedulerService::run(static function (string $message) use ($output) {
            $output->writeln($message);
        });

        $output->writeln(sprintf(
            'planned=%d created=%d generated=%d published=%d failed=%d',
            $stats['planned_slots'],
            $stats['created_tasks'],
            $stats['generated_tasks'],
            $stats['published_tasks'],
            $stats['failed_tasks']
        ));
    }
}
