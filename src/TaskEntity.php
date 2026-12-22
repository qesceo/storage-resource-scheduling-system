<?php
/**
 * 调度任务实体
 */
class TaskEntity {
    /** @var string 任务编号，唯一标识 */
    public $taskId;
    /** @var string 任务名称 */
    public $taskName;
    /** @var string 任务类型：backup 备份 / migrate 迁移 / sync 同步 / clean 清理 */
    public $taskType;
    /** @var int 优先级，数字越大越优先（1-10） */
    public $priority;
    /** @var string 计划开始时间 */
    public $startTime;
    /** @var string 计划结束时间 */
    public $endTime;
    /** @var string 调度策略：fifo 先来先服务 / priority 优先级 / window 时间窗 */
    public $scheduleStrategy;
    /** @var string 执行状态：pending 待执行 / running 执行中 / done 已完成 / failed 失败 */
    public $status;
    /** @var string 目标任务设备 */
    public $targetDevice;
    /** @var string 备注 */
    public $remark;

    public function __construct($taskId, $taskName, $taskType, $priority, $startTime, $endTime,
                                $scheduleStrategy, $status, $targetDevice, $remark = '') {
        $this->taskId = $taskId;
        $this->taskName = $taskName;
        $this->taskType = $taskType;
        $this->priority = (int) $priority;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->scheduleStrategy = $scheduleStrategy;
        $this->status = $status;
        $this->targetDevice = $targetDevice;
        $this->remark = $remark;
    }

    public function toArray() {
        return [
            'taskId'           => $this->taskId,
            'taskName'         => $this->taskName,
            'taskType'         => $this->taskType,
            'priority'         => $this->priority,
            'startTime'        => $this->startTime,
            'endTime'          => $this->endTime,
            'scheduleStrategy' => $this->scheduleStrategy,
            'status'           => $this->status,
            'targetDevice'     => $this->targetDevice,
            'remark'           => $this->remark
        ];
    }
}
