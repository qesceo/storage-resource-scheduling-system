<?php
require_once __DIR__ . '/TaskService.php';

/**
 * 任务调度控制器：接收请求参数 -> 组装实体 -> 调用服务层 -> 返回 DTO
 */
class TaskController {
    private $taskService;

    public function __construct(TaskService $taskService) {
        $this->taskService = $taskService;
    }

    public function addTaskAction(array $post) {
        $task = new TaskEntity(
            isset($post['taskId']) ? trim($post['taskId']) : '',
            isset($post['taskName']) ? trim($post['taskName']) : '',
            isset($post['taskType']) ? $post['taskType'] : 'backup',
            isset($post['priority']) ? $post['priority'] : 5,
            isset($post['startTime']) ? $post['startTime'] : date('Y-m-d H:i:s'),
            isset($post['endTime']) ? $post['endTime'] : date('Y-m-d H:i:s', time() + 3600),
            isset($post['scheduleStrategy']) ? $post['scheduleStrategy'] : 'priority',
            'pending',
            isset($post['targetDevice']) ? $post['targetDevice'] : '',
            isset($post['remark']) ? $post['remark'] : ''
        );
        if ($task->taskId === '' || $task->taskName === '' || $task->targetDevice === '') {
            return new TaskDTO(null, '任务编号、任务名称、目标设备不能为空', false);
        }
        return $this->taskService->addTask($task);
    }

    public function deleteTaskAction($taskId) {
        return $this->taskService->deleteTask($taskId);
    }

    public function updateTaskAction(array $post) {
        $task = new TaskEntity(
            isset($post['taskId']) ? trim($post['taskId']) : '',
            isset($post['taskName']) ? trim($post['taskName']) : '',
            isset($post['taskType']) ? $post['taskType'] : 'backup',
            isset($post['priority']) ? $post['priority'] : 5,
            isset($post['startTime']) ? $post['startTime'] : '',
            isset($post['endTime']) ? $post['endTime'] : '',
            isset($post['scheduleStrategy']) ? $post['scheduleStrategy'] : 'priority',
            isset($post['status']) ? $post['status'] : 'pending',
            isset($post['targetDevice']) ? $post['targetDevice'] : '',
            isset($post['remark']) ? $post['remark'] : ''
        );
        return $this->taskService->updateTask($task);
    }

    public function searchTasksAction(array $conditions) {
        return $this->taskService->searchTasks($conditions);
    }

    public function getTasksByPageAction($page, $pageSize) {
        return $this->taskService->getTasksByPage($page, $pageSize);
    }

    public function buildScheduleQueueAction($strategy = 'priority') {
        return $this->taskService->buildScheduleQueue($strategy);
    }

    public function executeTaskAction($taskId) {
        return $this->taskService->executeTask($taskId);
    }
}
