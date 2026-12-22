<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------

$commands = [
    // 注册创建的任务
    'task:do' => \app\command\Task::class,
];

if (PHP_SAPI == 'cli') {
    $apps = cmf_scan_dir(APP_PATH . '*', GLOB_ONLYDIR);

    foreach ($apps as $app) {
        $commandFile = APP_PATH . $app . '/command.php';

        if (file_exists($commandFile)) {
            $mCommands = include $commandFile;
            if (is_array($mCommands)) {
                $commands = array_merge($commands, $mCommands);
            }
        }
    }

    $plugins = cmf_scan_dir(WEB_ROOT . '/plugins/*', GLOB_ONLYDIR);

    foreach ($plugins as $plugin) {
        $commandFile = WEB_ROOT . "/plugins/$plugin/command.php";

        if (file_exists($commandFile)) {
            $mCommands = include $commandFile;
            if (is_array($mCommands)) {
                $commands = array_merge($commands, $mCommands);
            }
        }
    }
}

return [
    // 指令定义
    'commands' => $commands,
];
