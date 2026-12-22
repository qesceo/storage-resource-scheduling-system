<?php
require_once __DIR__ . '/MonitoringService.php';

/**
 * 监控控制器：性能采集 / 故障处理 / 数据迁移
 */
class MonitoringController {
    private $monitoringService;

    public function __construct(MonitoringService $monitoringService) {
        $this->monitoringService = $monitoringService;
    }

    public function collectPerformanceAction(array $post) {
        $record = new PerformanceRecord(
            isset($post['recordId']) ? $post['recordId'] : 'P-' . time(),
            isset($post['deviceName']) ? $post['deviceName'] : '',
            isset($post['readSpeed']) ? $post['readSpeed'] : 0,
            isset($post['writeSpeed']) ? $post['writeSpeed'] : 0,
            isset($post['usageRate']) ? $post['usageRate'] : 0,
            isset($post['responseTime']) ? $post['responseTime'] : 0,
            isset($post['throughput']) ? $post['throughput'] : 0,
            isset($post['collectTime']) ? $post['collectTime'] : null
        );
        if ($record->deviceName === '') {
            return new MonitorDTO(null, '设备名称不能为空', false);
        }
        return $this->monitoringService->collectPerformance($record);
    }

    public function latestPerformanceAction($deviceName) {
        return $this->monitoringService->getLatestPerformance($deviceName);
    }

    public function averagePerformanceAction($deviceName) {
        return $this->monitoringService->getAveragePerformance($deviceName);
    }

    public function listFaultsAction(array $conditions = []) {
        return $this->monitoringService->listFaults($conditions);
    }

    public function closeFaultAction($faultId, $solution = '') {
        return $this->monitoringService->closeFault($faultId, $solution);
    }

    public function createMigrationAction(array $post) {
        $migration = new MigrationRecord(
            isset($post['migrationId']) ? $post['migrationId'] : 'M-' . time(),
            isset($post['sourceDevice']) ? $post['sourceDevice'] : '',
            isset($post['targetDevice']) ? $post['targetDevice'] : '',
            isset($post['dataSize']) ? $post['dataSize'] : 0,
            'waiting',
            null,
            null,
            isset($post['remark']) ? $post['remark'] : ''
        );
        if ($migration->sourceDevice === '' || $migration->targetDevice === '') {
            return new MonitorDTO(null, '源设备与目标设备不能为空', false);
        }
        return $this->monitoringService->createMigration($migration);
    }

    public function runMigrationAction($migrationId) {
        return $this->monitoringService->runMigration($migrationId);
    }

    public function listMigrationsAction() {
        return $this->monitoringService->listMigrations();
    }

    public function overviewAction(array $devices, array $resources = []) {
        return $this->monitoringService->getStorageOverview($devices, $resources);
    }

    public function setThresholdAction(array $threshold) {
        return $this->monitoringService->setThreshold($threshold);
    }
}
