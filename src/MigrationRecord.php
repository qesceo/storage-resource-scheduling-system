<?php
/**
 * 数据迁移记录
 */
class MigrationRecord {
    public $migrationId;
    public $sourceDevice;
    public $targetDevice;
    /** 迁移数据量，单位 GB */
    public $dataSize;
    /** 状态：waiting / running / success / failed */
    public $status;
    public $startTime;
    public $endTime;
    public $remark;

    public function __construct($migrationId, $sourceDevice, $targetDevice, $dataSize,
                                $status = 'waiting', $startTime = null, $endTime = null, $remark = '') {
        $this->migrationId = $migrationId;
        $this->sourceDevice = $sourceDevice;
        $this->targetDevice = $targetDevice;
        $this->dataSize = (float) $dataSize;
        $this->status = $status;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->remark = $remark;
    }

    public function toArray() {
        return [
            'migrationId'  => $this->migrationId,
            'sourceDevice' => $this->sourceDevice,
            'targetDevice' => $this->targetDevice,
            'dataSize'     => $this->dataSize,
            'status'       => $this->status,
            'startTime'    => $this->startTime,
            'endTime'      => $this->endTime,
            'remark'       => $this->remark
        ];
    }
}
