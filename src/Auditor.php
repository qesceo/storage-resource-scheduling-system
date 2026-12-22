<?php
/**
 * 操作审计组件
 * 与 Logger 区别：Logger 记录系统运行日志，Auditor 专门记录"谁在什么时候做了什么业务操作"，用于安全审计。
 */
class Auditor {
    private $auditFile;
    private $operator;

    public function __construct($auditFile, $operator = 'system') {
        $this->auditFile = $auditFile;
        $this->operator = $operator;
    }

    public function setOperator($operator) {
        $this->operator = $operator;
    }

    /**
     * 写入一条审计记录
     * @param string $action 操作动作，如"新增资源"
     * @param string $target 操作对象
     * @return bool
     */
    public function audit($action, $target = '') {
        $entry = [
            'time'     => date('Y-m-d H:i:s'),
            'operator' => $this->operator,
            'action'   => $action,
            'target'   => $target,
            'ip'       => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'cli'
        ];
        return file_put_contents(
            $this->auditFile,
            json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND
        ) !== false;
    }

    /**
     * 查询审计记录，支持按操作人/动作/时间范围过滤
     * @param array $conditions
     * @return array
     */
    public function query(array $conditions = []) {
        if (!file_exists($this->auditFile)) {
            return [];
        }
        $result = [];
        $handle = fopen($this->auditFile, 'r');
        while (($line = fgets($handle)) !== false) {
            $record = json_decode(trim($line), true);
            if (!is_array($record)) {
                continue;
            }
            $match = true;
            foreach ($conditions as $key => $value) {
                if (!isset($record[$key]) || $record[$key] !== $value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                $result[] = $record;
            }
        }
        fclose($handle);
        return $result;
    }
}
