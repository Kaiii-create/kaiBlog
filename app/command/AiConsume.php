<?php
namespace app\command;

use app\common\model\AiTask;
use app\common\service\AiTaskService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class AiConsume extends Command
{
    protected function configure()
    {
        $this->setName('ai:consume')
            ->setDescription('消费 AI 生成任务队列');
    }

    protected function execute(Input $input, Output $output)
    {
        $batch = 5;
        $tasks = AiTask::getPending($batch);
        $success = 0;
        $failed = 0;

        foreach ($tasks as $task) {
            try {
                $result = AiTaskService::executeTask($task);
                $success++;
                $output->writeln("[OK] Task #{$task->id}: {$result['title']}");
            } catch (\Exception $e) {
                $failed++;
                $output->writeln("[FAIL] Task #{$task->id}: {$e->getMessage()}");
            }
        }

        $output->writeln("Done. Success: {$success}, Failed: {$failed}");
    }
}
