<?php

namespace app\command;

use api\wxapp\controller\AutoDoController;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class Task extends Command
{
    //宝塔中定时任务 执行脚本   /www/server/php/80/bin/php /www/wwwroot/xcxdz099.zhenwen.net/think task:do

    protected function configure()
    {
        // 指令配置
        $this->setName('task:do') // 设置指令名称，将来在命令行用 php think task:do 调用
        ->setDescription('定时任务'); // 设置指令描述
    }

    protected function execute(Input $input, Output $output)
    {
        (new AutoDoController())->task();

        $msg = '定时任务执行成功：' . date('Y-m-d H:i:s');
        $output->writeln($msg);
    }
}
