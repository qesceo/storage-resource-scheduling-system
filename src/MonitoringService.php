<?php
require_once __DIR__ . '/PerformanceRecord.php';
require_once __DIR__ . '/FaultRecord.php';
require_once __DIR__ . '/MigrationRecord.php';
require_once __DIR__ . '/MonitorDTO.php';

/**
 * 监控业务层
 * 覆盖三块能力：性能采集与阈值预警、故障登记与闭环、数据迁移全流程跟踪
 */
class MonitoringService {
    private $performanceRecords = [];
    private $faultRecords = [];
    private $migrationRecords = [];

    private $cache;
    private $logger;
    private $permissionManager;
    private $auditor;

    /** @var array 告警阈值，可被 setThreshold 覆盖 */
    private $threshold = [
        'usageRate'    => 85.0,
        'responseTime' => 200.0
    ];

    public function __construct($cache, $logger, $permissionManager, $auditor, array $threshold = []) {
        $this->cache = $cache;
        $this->logger = $logger;
        $this->permissionManager = $permissionManager;
        $this->auditor = $auditor;
        if (!empty($threshold)) {
            $this->threshold = array_merge($this->threshold, $threshold);
        }
    }

    public function setThreshold(array $threshold) {
        if (!$this->permissionManager->checkPermission('config_system')) {
            return new MonitorDTO(null, '没有修改系统配置的权限', false);
        }
        $this->threshold = array_merge($this->threshold, $threshold);
        $this->logger->log('修改告警阈值: ' . json_encode($this->threshold));
        $this->auditor->audit('修改告警阈值', json_encode($this->threshold));
        return new MonitorDTO($this->threshold, '阈值配置更新成功', true);
    }

    /** 采集一条性能数据，超阈值自动生成故障预警 */
    public function collectPerformance(PerformanceRecord $record) {
        if (!$this->permissionManager->checkPermission('collect_performance')) {
            return new MonitorDTO(null, '没有性能采集的权限', false);
        }
        $this->performanceRecords[] = $record;
        $this->cache->clear();

        $autoFaults = [];
        if ($record->usageRate >= $this->threshold['usageRate']) {
            $autoFaults[] = $this->raiseFault(new FaultRecord(
                'F-' . $record->deviceName . '-' . time() . '-usage',
                $record->deviceName,
                $record->usageRate >= 95 ? 'critical' : 'warn',
                '磁盘使用率达到 ' . $record->usageRate . '%',
                '该设备承载的业务写入可能受影响',
                '建议清理历史数据或扩容'
            ));
        }
        if ($record->responseTime >= $this->threshold['responseTime']) {
            $autoFaults[] = $this->raiseFault(new FaultRecord(
                'F-' . $record->deviceName . '-' . time() . '-resp',
                $record->deviceName,
                'warn',
                '平均响应时间达到 ' . $record->responseTime . ' ms',
                '上层业务读写时延升高',
                '检查设备负载与链路带宽'
            ));
        }

        $this->logger->log('采集性能数据: ' . $record->deviceName);
        return new MonitorDTO([
            'record'    => $record->toArray(),
            'autoFault' => array_map(function (MonitorDTO $dto) { return $dto->data; }, $autoFaults)
        ], '性能数据采集成功', true);
    }

    /** 设备最新性能快照 */
    public function getLatestPerformance($deviceName) {
        $latest = null;
        foreach ($this->performanceRecords as $record) {
            if ($record->deviceName === $deviceName) {
                if ($latest === null || strtotime($record->collectTime) >= strtotime($latest->collectTime)) {
                    $latest = $record;
                }
            }
        }
        if ($latest === null) {
            return new MonitorDTO(null, '未采集到该设备的性能数据', false);
        }
        return new MonitorDTO($latest->toArray(), '查询成功', true);
    }

    /** 设备性能均值，用于趋势判断 */
    public function getAveragePerformance($deviceName) {
        $sum = ['readSpeed' => 0, 'writeSpeed' => 0, 'usageRate' => 0,
                'responseTime' => 0, 'throughput' => 0];
        $count = 0;
        foreach ($this->performanceRecords as $record) {
            if ($record->deviceName !== $deviceName) {
                continue;
            }
            $count++;
            $sum['readSpeed'] += $record->readSpeed;
            $sum['writeSpeed'] += $record->writeSpeed;
            $sum['usageRate'] += $record->usageRate;
            $sum['responseTime'] += $record->responseTime;
            $sum['throughput'] += $record->throughput;
        }
        if ($count === 0) {
            return new MonitorDTO(null, '未采集到该设备的性能数据', false);
        }
        $average = ['deviceName' => $deviceName, 'sampleCount' => $count];
        foreach ($sum as $key => $value) {
            $average[$key] = round($value / $count, 2);
        }
        return new MonitorDTO($average, '查询成功', true);
    }

    /** 登记故障 */
    public function raiseFault(FaultRecord $fault) {
        $this->faultRecords[] = $fault;
        $this->cache->clear();
        $this->logger->log('故障预警: [' . $fault->level . '] ' . $fault->deviceName . ' - ' . $fault->description);
        $this->auditor->audit('新增故障预警', $fault->deviceName . ' / ' . $fault->description);
        return new MonitorDTO($fault->toArray(), '故障预警登记成功', true);
    }

    /** 故障列表，可按级别/状态过滤 */
    public function listFaults(array $conditions = []) {
        $result = [];
        foreach ($this->faultRecords as $fault) {
            $match = true;
            foreach ($conditions as $key => $value) {
                if ($value === '' || $value === null) {
                    continue;
                }
                if (!isset($fault->$key) || (string) $fault->$key !== (string) $value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                $result[] = $fault->toArray();
            }
        }
        return new MonitorDTO($result, '故障列表查询成功', true);
    }

    /** 关闭故障（闭环处理） */
    public function closeFault($faultId, $solution = '') {
        if (!$this->permissionManager->checkPermission('handle_fault')) {
            return new MonitorDTO(null, '没有处理故障的权限', false);
        }
        foreach ($this->faultRecords as $key => $fault) {
            if ($fault->faultId !== $faultId) {
                continue;
            }
            $fault->status = 'closed';
            if ($solution !== '') {
                $fault->solution = $solution;
            }
            $this->faultRecords[$key] = $fault;
            $this->cache->clear();
            $this->logger->log('故障已关闭: ' . $faultId);
            $this->auditor->audit('关闭故障', $faultId);
            return new MonitorDTO($fault->toArray(), '故障已关闭', true);
        }
        return new MonitorDTO(null, '未找到指定故障记录', false);
    }

    /** 创建迁移任务 */
    public function createMigration(MigrationRecord $migration) {
        if (!$this->permissionManager->checkPermission('data_migration')) {
            return new MonitorDTO(null, '没有数据迁移的权限', false);
        }
        if ($migration->sourceDevice === $migration->targetDevice) {
            return new MonitorDTO(null, '源设备与目标设备不能相同', false);
        }
        $this->migrationRecords[] = $migration;
        $this->cache->clear();
        $this->logger->log('创建迁移任务: ' . $migration->migrationId);
        $this->auditor->audit('创建迁移任务', $migration->migrationId);
        return new MonitorDTO($migration->toArray(), '迁移任务创建成功', true);
    }

    /** 执行迁移：waiting -> running -> success */
    public function runMigration($migrationId) {
        if (!$this->permissionManager->checkPermission('data_migration')) {
            return new MonitorDTO(null, '没有数据迁移的权限', false);
        }
        foreach ($this->migrationRecords as $key => $migration) {
            if ($migration->migrationId !== $migrationId) {
                continue;
            }
            if ($migration->status === 'success') {
                return new MonitorDTO(null, '该迁移任务已完成', false);
            }
            $migration->status = 'running';
            $migration->startTime = date('Y-m-d H:i:s');
            $this->migrationRecords[$key] = $migration;

            // 原型阶段：按数据量估算耗时，直接判定完成
            $migration->status = 'success';
            $migration->endTime = date('Y-m-d H:i:s');
            $this->migrationRecords[$key] = $migration;
            $this->cache->clear();
            $this->logger->log('迁移任务完成: ' . $migrationId);
            $this->auditor->audit('迁移任务完成', $migrationId);
            return new MonitorDTO($migration->toArray(), '迁移完成', true);
        }
        return new MonitorDTO(null, '未找到指定迁移任务', false);
    }

    public function listMigrations() {
        return new MonitorDTO(
            array_map(function (MigrationRecord $m) { return $m->toArray(); }, $this->migrationRecords),
            '迁移列表查询成功',
            true
        );
    }

    /**
     * 资源总览：汇总存储设备的容量使用情况
     * @param array $devices StorageDevice 实体数组
     * @param array $resources ResourceEntity 数组，用于统计已分配容量
     */
    public function getStorageOverview(array $devices, array $resources = []) {
        $totalCapacity = 0.0;
        $deviceCount = count($devices);
        foreach ($devices as $device) {
            $totalCapacity += (float) $device->getDeviceCapacity();
        }
        $allocated = 0.0;
        foreach ($resources as $resource) {
            $allocated += (float) $resource->resourceCapacity;
        }
        $remaining = max(0, $totalCapacity - $allocated);
        $usageRate = $totalCapacity > 0 ? round($allocated / $totalCapacity * 100, 2) : 0;

        return new MonitorDTO([
            'deviceCount'     => $deviceCount,
            'totalCapacity'   => $totalCapacity,
            'allocated'       => $allocated,
            'remaining'       => $remaining,
            'usageRate'       => $usageRate,
            'openFaultCount'  => count(array_filter($this->faultRecords, function (FaultRecord $f) {
                return $f->status !== 'closed';
            })),
            'pendingTaskCount' => 0
        ], '资源总览统计成功', true);
    }
}
