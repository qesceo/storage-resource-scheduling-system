<?php
require_once __DIR__ . '/TaskDTO.php';

/**
 * 任务调度视图层
 */
class TaskGUI {

    public function showTaskList(array $rows) {
        $html = '<table border="1" cellpadding="6" cellspacing="0">';
        $html .= '<tr><th>任务编号</th><th>任务名称</th><th>类型</th><th>优先级</th>'
            . '<th>开始时间</th><th>结束时间</th><th>调度策略</th><th>状态</th><th>目标设备</th><th>备注</th></tr>';
        if (empty($rows)) {
            $html .= '<tr><td colspan="10">暂无任务数据</td></tr>';
        } else {
            foreach ($rows as $row) {
                $html .= '<tr>'
                    . '<td>' . htmlspecialchars($row['taskId']) . '</td>'
                    . '<td>' . htmlspecialchars($row['taskName']) . '</td>'
                    . '<td>' . htmlspecialchars($row['taskType']) . '</td>'
                    . '<td>' . htmlspecialchars($row['priority']) . '</td>'
                    . '<td>' . htmlspecialchars($row['startTime']) . '</td>'
                    . '<td>' . htmlspecialchars($row['endTime']) . '</td>'
                    . '<td>' . htmlspecialchars($row['scheduleStrategy']) . '</td>'
                    . '<td>' . htmlspecialchars($row['status']) . '</td>'
                    . '<td>' . htmlspecialchars($row['targetDevice']) . '</td>'
                    . '<td>' . htmlspecialchars($row['remark']) . '</td>'
                    . '</tr>';
            }
        }
        $html .= '</table>';
        return $html;
    }

    public function showAddTaskForm() {
        $fields = [
            'taskId'           => '任务编号',
            'taskName'         => '任务名称',
            'taskType'         => '任务类型（backup/migrate/sync/clean）',
            'priority'         => '优先级（1-10）',
            'startTime'        => '计划开始时间（Y-m-d H:i:s）',
            'endTime'          => '计划结束时间（Y-m-d H:i:s）',
            'scheduleStrategy' => '调度策略（fifo/priority/window）',
            'targetDevice'     => '目标设备',
            'remark'           => '备注'
        ];
        $html = '<form method="post" action="?action=addTask">';
        foreach ($fields as $name => $label) {
            $html .= '<label for="' . $name . '">' . $label . '：</label>';
            $html .= '<input type="text" id="' . $name . '" name="' . $name . '"><br>';
        }
        $html .= '<input type="submit" value="新增任务">';
        $html .= '</form>';
        return $html;
    }

    public function showExecuteTaskForm() {
        $html = '<form method="post" action="?action=executeTask">';
        $html .= '<label for="taskId">任务编号：</label>';
        $html .= '<input type="text" id="taskId" name="taskId"><br>';
        $html .= '<input type="submit" value="立即执行">';
        $html .= '</form>';
        return $html;
    }

    public function showQueueForm() {
        $html = '<form method="get" action="">';
        $html .= '<label for="strategy">调度策略：</label>';
        $html .= '<select id="strategy" name="strategy">'
            . '<option value="priority">优先级调度</option>'
            . '<option value="fifo">先来先服务</option>'
            . '<option value="window">时间窗最短优先</option>'
            . '</select>';
        $html .= '<input type="hidden" name="action" value="buildScheduleQueue">';
        $html .= '<input type="submit" value="生成调度队列">';
        $html .= '</form>';
        return $html;
    }

    public function showMessage(TaskDTO $dto) {
        $class = $dto->success ? 'success' : 'error';
        return '<div class="' . $class . '">' . htmlspecialchars($dto->message) . '</div>';
    }
}
