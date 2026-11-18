<?php
namespace app\command;

use app\common\model\AiTask;
use app\common\service\AiTaskService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class AiPublish extends Command
{
    protected function configure()
    {
        $this->setName('ai:publish')
            ->setDescription('发布已完成的 AI 生成任务为文章');
    }

    protected function execute(Input $input, Output $output)
    {
        $batch = 3;
        $tasks = AiTask::getReadyToPublish($batch);
        $published = 0;

        foreach ($tasks as $task) {
            try {
                $result = AiTaskService::publishTask($task);
                $published++;
                $output->writeln("[OK] Task #{$task->id} -> Article #{$result['article_id']}: {$result['title']}");
            } catch (\Exception $e) {
                $output->writeln("[FAIL] Task #{$task->id}: {$e->getMessage()}");
            }
        }

        $output->writeln("Published: {$published}");
    }
}
