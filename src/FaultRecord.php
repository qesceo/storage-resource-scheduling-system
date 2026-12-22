<?php
/**
 * 故障预警记录
 */
class FaultRecord {
    public $faultId;
    public $deviceName;
    /** 故障级别：info / warn / error / critical */
    public $level;
    public $description;
    /** 影响范围描述 */
    public $impactScope;
    /** 处理方案 */
    public $solution;
    /** 状态：open 未处理 / handling 处理中 / closed 已关闭 */
    public $status;
    public $createTime;

    public function __construct($faultId, $deviceName, $level, $description,
                                $impactScope, $solution = '', $status = 'open', $createTime = null) {
        $this->faultId = $faultId;
        $this->deviceName = $deviceName;
        $this->level = $level;
        $this->description = $description;
        $this->impactScope = $impactScope;
        $this->solution = $solution;
        $this->status = $status;
        $this->createTime = $createTime ?: date('Y-m-d H:i:s');
    }

    public function toArray() {
        return [
            'faultId'     => $this->faultId,
            'deviceName'  => $this->deviceName,
            'level'       => $this->level,
            'description' => $this->description,
            'impactScope' => $this->impactScope,
            'solution'    => $this->solution,
            'status'      => $this->status,
            'createTime'  => $this->createTime
        ];
    }
}
