<?php
/**
 * 命令行演示脚本（不依赖 Web 服务器与 Slim，只要装了 PHP 即可运行）
 * 用法：php src/demo.php
 *
 * 演示完整业务链路：
 * 1. 新增存储设备 -> 2. 分配存储资源 -> 3. 创建调度任务 -> 4. 生成调度队列
 * -> 5. 执行任务 -> 6. 采集性能数据（自动触发故障预警）-> 7. 创建并执行数据迁移 -> 8. 资源总览统计
 */

require_once __DIR__ . '/bootstrap.php';

$services = buildServices();
$deviceService = $services['deviceService'];
$resourceService = $services['resourceService'];
$taskService = $services['taskService'];
$monitoringService = $services['monitoringService'];

function line($title) {
    echo PHP_EOL . '===== ' . $title . ' =====' . PHP_EOL;
}

line('1. 新增存储设备');
$deviceService->addDevice(new StorageDevice(
    'DEV-SZ-01', 'OceanStor 5300', '华为', '2048',
    'online', '深圳机房A区', '张工'
));
$deviceService->addDevice(new StorageDevice(
    'DEV-SZ-02', 'Unity 480F', 'Dell EMC', '1024',
    'online', '深圳机房A区', '李工'
));
$deviceList = $deviceService->searchDevices([]);
foreach ($deviceList as $device) {
    echo '- ' . $device->getDeviceName() . ' | ' . $device->getDeviceModel()
        . ' | ' . $device->getDeviceCapacity() . 'GB | ' . $device->getDeviceStatus() . PHP_EOL;
}

line('2. 新增资源分配记录');
$resourceService->addResource(new ResourceEntity(
    '研发共享存储', '块存储', '500', date('Y-m-d'),
    '研发一部', 'allocated', '代码仓库与构建产物存放', 'RES-0001', '季度扩容'
));
$resourceService->addResource(new ResourceEntity(
    '备份存储池', '对象存储', '800', date('Y-m-d'),
    '运维部', 'allocated', '数据库全量与增量备份', 'RES-0002', '保留 90 天'
));
$resourceSearch = $resourceService->searchResources([]);
foreach ($resourceSearch->resource as $resource) {
    echo '- ' . $resource->resourceIdentifier . ' | ' . $resource->resourceName
        . ' | ' . $resource->resourceCapacity . 'GB | ' . $resource->resourceStatus . PHP_EOL;
}

line('3. 创建调度任务（不同优先级）');
$taskService->addTask(new TaskEntity(
    'T-0001', '数据库全量备份', 'backup', 9,
    date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 3600),
    'priority', 'pending', 'DEV-SZ-02', '每日 02:00 执行'
));
$taskService->addTask(new TaskEntity(
    'T-0002', '冷数据归档同步', 'sync', 5,
    date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 7200),
    'priority', 'pending', 'DEV-SZ-01', '每周一次'
));
$taskService->addTask(new TaskEntity(
    'T-0003', '日志清理', 'clean', 2,
    date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + 1800),
    'priority', 'pending', 'DEV-SZ-01', '保留近 30 天日志'
));

line('4. 按优先级生成调度队列');
$queue = $taskService->buildScheduleQueue('priority');
foreach ($queue->data as $index => $task) {
    echo ($index + 1) . '. ' . $task['taskName'] . '（优先级 ' . $task['priority'] . '）' . PHP_EOL;
}

line('5. 执行队首任务');
$first = $queue->data[0];
$execResult = $taskService->executeTask($first['taskId']);
echo $execResult->message . PHP_EOL;

line('6. 采集性能数据（使用率 92% 触发自动预警）');
$collect = $monitoringService->collectPerformance(new PerformanceRecord(
    'P-0001', 'DEV-SZ-01', 320.5, 180.2, 92.0, 210.0, 500.7
));
echo '采集结果: ' . $collect->message . PHP_EOL;
foreach ($collect->data['autoFault'] as $fault) {
    echo '- 自动预警[' . $fault['level'] . '] ' . $fault['description']
        . '，处理建议：' . $fault['solution'] . PHP_EOL;
}

line('7. 创建并执行数据迁移');
$migration = $monitoringService->createMigration(new MigrationRecord(
    'M-0001', 'DEV-SZ-02', 'DEV-SZ-01', 300, 'waiting', null, null, '冷数据下沉'
));
echo $migration->message . PHP_EOL;
$runMigration = $monitoringService->runMigration('M-0001');
echo $runMigration->message . '，状态：' . $runMigration->data['status'] . PHP_EOL;

line('8. 资源总览统计');
$overview = $monitoringService->getStorageOverview(
    $deviceService->searchDevices([]),
    $resourceSearch->resource
);
echo '设备数量：' . $overview->data['deviceCount'] . PHP_EOL;
echo '总容量：' . $overview->data['totalCapacity'] . 'GB' . PHP_EOL;
echo '已分配：' . $overview->data['allocated'] . 'GB' . PHP_EOL;
echo '剩余：' . $overview->data['remaining'] . 'GB' . PHP_EOL;
echo '使用率：' . $overview->data['usageRate'] . '%' . PHP_EOL;
echo '未关闭故障：' . $overview->data['openFaultCount'] . ' 条' . PHP_EOL;

line('演示结束');
echo '运行日志：runtime/app.log，审计日志：runtime/audit.log' . PHP_EOL;
