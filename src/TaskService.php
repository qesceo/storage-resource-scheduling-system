<?php
require_once __DIR__ . '/TaskEntity.php';
require_once __DIR__ . '/TaskDTO.php';

/**
 * 任务调度业务层
 * 核心职责：任务的增删改查 + 调度排序 + 执行状态机流转
 */
class TaskService {
    /** @var TaskEntity[] */
    private $tasks = [];
    private $cache;
    private $logger;
    private $permissionManager;
    private $auditor;

    public function __construct($cache, $logger, $permissionManager, $auditor) {
        $this->cache = $cache;
        $this->logger = $logger;
        $this->permissionManager = $permissionManager;
        $this->auditor = $auditor;
    }

    /** 新增调度任务 */
    public function addTask(TaskEntity $task) {
        if (!$this->permissionManager->checkPermission('add_task')) {
            return new TaskDTO(null, '没有新增任务的权限', false);
        }
        if ($this->findById($task->taskId) !== null) {
            return new TaskDTO(null, '任务编号已存在：' . $task->taskId, false);
        }
        if (strtotime($task->endTime) <= strtotime($task->startTime)) {
            return new TaskDTO(null, '结束时间必须晚于开始时间', false);
        }
        if ($task->priority < 1 || $task->priority > 10) {
            return new TaskDTO(null, '优先级取值范围为 1-10', false);
        }
        $this->tasks[] = $task;
        $this->cache->clear();
        $this->logger->log('新增调度任务: ' . $task->taskName);
        $this->auditor->audit('新增调度任务', $task->taskName);
        return new TaskDTO($task->toArray(), '任务新增成功', true);
    }

    /** 删除任务 */
    public function deleteTask($taskId) {
        if (!$this->permissionManager->checkPermission('delete_task')) {
            return new TaskDTO(null, '没有删除任务的权限', false);
        }
        foreach ($this->tasks as $key => $task) {
            if ($task->taskId === $taskId) {
                if ($task->status === 'running') {
                    return new TaskDTO(null, '任务执行中，不允许删除', false);
                }
                unset($this->tasks[$key]);
                $this->tasks = array_values($this->tasks);
                $this->cache->clear();
                $this->logger->log('删除调度任务: ' . $task->taskName);
                $this->auditor->audit('删除调度任务', $task->taskName);
                return new TaskDTO($task->toArray(), '任务删除成功', true);
            }
        }
        return new TaskDTO(null, '未找到指定任务', false);
    }

    /** 修改任务 */
    public function updateTask(TaskEntity $task) {
        if (!$this->permissionManager->checkPermission('update_task')) {
            return new TaskDTO(null, '没有修改任务的权限', false);
        }
        foreach ($this->tasks as $key => $existing) {
            if ($existing->taskId === $task->taskId) {
                if ($existing->status === 'running') {
                    return new TaskDTO(null, '任务执行中，不允许修改', false);
                }
                $this->tasks[$key] = $task;
                $this->cache->clear();
                $this->logger->log('修改调度任务: ' . $task->taskName);
                $this->auditor->audit('修改调度任务', $task->taskName);
                return new TaskDTO($task->toArray(), '任务修改成功', true);
            }
        }
        return new TaskDTO(null, '未找到指定任务', false);
    }

    /** 条件查询 */
    public function searchTasks(array $conditions) {
        if (!$this->permissionManager->checkPermission('search_tasks')) {
            return new TaskDTO(null, '没有查询任务的权限', false);
        }
        $cacheKey = 'task_search_' . md5(serialize($conditions));
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return new TaskDTO($cached, '任务查询成功（命中缓存）', true);
        }
        $result = [];
        foreach ($this->tasks as $task) {
            $match = true;
            foreach ($conditions as $key => $value) {
                if ($value === '' || $value === null) {
                    continue;
                }
                if (!isset($task->$key) || (string) $task->$key !== (string) $value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                $result[] = $task->toArray();
            }
        }
        $this->cache->set($cacheKey, $result);
        $this->logger->log('查询调度任务，条件: ' . json_encode($conditions, JSON_UNESCAPED_UNICODE));
        return new TaskDTO($result, '任务查询成功', true);
    }

    /** 分页查询 */
    public function getTasksByPage($page, $pageSize) {
        if (!$this->permissionManager->checkPermission('search_tasks')) {
            return new TaskDTO(null, '没有查询任务的权限', false);
        }
        $page = max(1, (int) $page);
        $pageSize = max(1, (int) $pageSize);
        $total = count($this->tasks);
        $offset = ($page - 1) * $pageSize;
        $rows = array_slice($this->tasks, $offset, $pageSize);
        $data = [
            'total'     => $total,
            'page'      => $page,
            'pageSize'  => $pageSize,
            'totalPage' => (int) ceil($total / $pageSize),
            'rows'      => array_map(function (TaskEntity $t) { return $t->toArray(); }, $rows)
        ];
        return new TaskDTO($data, '分页查询成功', true);
    }

    /**
     * 计算待执行队列（调度核心）
     * @param string $strategy fifo | priority | window
     * @return TaskDTO
     */
    public function buildScheduleQueue($strategy = 'priority') {
        if (!$this->permissionManager->checkPermission('search_tasks')) {
            return new TaskDTO(null, '没有查看调度队列的权限', false);
        }
        $pending = array_values(array_filter($this->tasks, function (TaskEntity $t) {
            return $t->status === 'pending';
        }));

        switch ($strategy) {
            case 'fifo':
                usort($pending, function (TaskEntity $a, TaskEntity $b) {
                    return strtotime($a->startTime) <=> strtotime($b->startTime);
                });
                break;
            case 'window':
                usort($pending, function (TaskEntity $a, TaskEntity $b) {
                    $spanA = strtotime($a->endTime) - strtotime($a->startTime);
                    $spanB = strtotime($b->endTime) - strtotime($b->startTime);
                    return $spanA <=> $spanB;
                });
                break;
            case 'priority':
            default:
                usort($pending, function (TaskEntity $a, TaskEntity $b) {
                    if ($a->priority === $b->priority) {
                        return strtotime($a->startTime) <=> strtotime($b->startTime);
                    }
                    return $b->priority <=> $a->priority;
                });
                break;
        }

        $queue = array_map(function (TaskEntity $t) { return $t->toArray(); }, $pending);
        $this->logger->log('生成调度队列，策略: ' . $strategy . '，待执行任务 ' . count($queue) . ' 条');
        return new TaskDTO($queue, '调度队列生成成功', true);
    }

    /**
     * 执行任务：pending -> running -> done / failed
     * @param string $taskId
     * @return TaskDTO
     */
    public function executeTask($taskId) {
        if (!$this->permissionManager->checkPermission('execute_task')) {
            return new TaskDTO(null, '没有执行任务的权限', false);
        }
        foreach ($this->tasks as $key => $task) {
            if ($task->taskId !== $taskId) {
                continue;
            }
            if ($task->status === 'running') {
                return new TaskDTO(null, '任务已在执行中', false);
            }
            if ($task->status === 'done') {
                return new TaskDTO(null, '任务已完成，无需重复执行', false);
            }
            // 占用目标设备（简单互斥：同一设备同时只允许一个任务执行）
            foreach ($this->tasks as $other) {
                if ($other->taskId !== $taskId && $other->status === 'running'
                    && $other->targetDevice === $task->targetDevice) {
                    return new TaskDTO(null, '目标设备正在执行其他任务：' . $other->taskName, false);
                }
            }
            $task->status = 'running';
            $this->tasks[$key] = $task;
            $this->cache->clear();
            $this->logger->log('任务开始执行: ' . $task->taskName);
            $this->auditor->audit('执行调度任务', $task->taskName);

            // 模拟执行结果（原型阶段无真实存储驱动，按策略判定成功）
            $success = true;
            $task->status = $success ? 'done' : 'failed';
            $this->tasks[$key] = $task;
            $this->cache->clear();
            $this->logger->log('任务执行结束: ' . $task->taskName . '，状态: ' . $task->status);
            $this->auditor->audit('任务执行结束', $task->taskName . ' / ' . $task->status);
            return new TaskDTO($task->toArray(), '任务执行完成，状态：' . $task->status, true);
        }
        return new TaskDTO(null, '未找到指定任务', false);
    }

    /** 内部查找 */
    private function findById($taskId) {
        foreach ($this->tasks as $task) {
            if ($task->taskId === $taskId) {
                return $task;
            }
        }
        return null;
    }
}
