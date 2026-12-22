<?php
/**
 * 性能采集记录
 * 一条记录对应某台存储设备某一时刻的性能快照
 */
class PerformanceRecord {
    public $recordId;
    public $deviceName;
    /** 读写速度，单位 MB/s */
    public $readSpeed;
    public $writeSpeed;
    /** 磁盘使用率，0-100 */
    public $usageRate;
    /** 平均响应时间，单位 ms */
    public $responseTime;
    /** 吞吐量，单位 MB/s */
    public $throughput;
    /** 采集时间 */
    public $collectTime;

    public function __construct($recordId, $deviceName, $readSpeed, $writeSpeed,
                                $usageRate, $responseTime, $throughput, $collectTime = null) {
        $this->recordId = $recordId;
        $this->deviceName = $deviceName;
        $this->readSpeed = (float) $readSpeed;
        $this->writeSpeed = (float) $writeSpeed;
        $this->usageRate = (float) $usageRate;
        $this->responseTime = (float) $responseTime;
        $this->throughput = (float) $throughput;
        $this->collectTime = $collectTime ?: date('Y-m-d H:i:s');
    }

    public function toArray() {
        return [
            'recordId'     => $this->recordId,
            'deviceName'   => $this->deviceName,
            'readSpeed'    => $this->readSpeed,
            'writeSpeed'   => $this->writeSpeed,
            'usageRate'    => $this->usageRate,
            'responseTime' => $this->responseTime,
            'throughput'   => $this->throughput,
            'collectTime'  => $this->collectTime
        ];
    }
}
