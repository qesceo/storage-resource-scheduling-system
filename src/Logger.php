<?php
/**
 * 运行日志组件
 * 追加写入文本文件，格式：[时间] 内容
 */
class Logger {
    private $logFile;

    public function __construct($logFile) {
        $this->logFile = $logFile;
        $dir = dirname($logFile);
        if ($dir && !is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

    public function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $line = '[' . $timestamp . '] ' . $message . PHP_EOL;
        return file_put_contents($this->logFile, $line, FILE_APPEND) !== false;
    }

    /** 读取最近 N 行，用于日志查询页面 */
    public function tail($lines = 100) {
        if (!file_exists($this->logFile)) {
            return [];
        }
        $content = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_slice($content, max(0, count($content) - $lines));
    }

    public function clear() {
        return file_put_contents($this->logFile, '') !== false;
    }
}
