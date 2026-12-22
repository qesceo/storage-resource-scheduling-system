<?php
/**
 * 服务装配入口（简易容器）
 * 统一在这里加载类文件、初始化公共组件，Web 入口（index.php）与命令行演示（demo.php）共用。
 */

require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/PermissionManager.php';
require_once __DIR__ . '/Encryptor.php';
require_once __DIR__ . '/Auditor.php';
require_once __DIR__ . '/InputValidator.php';

require_once __DIR__ . '/StorageDevice.php';
require_once __DIR__ . '/StorageDeviceDTO.php';
require_once __DIR__ . '/StorageDeviceService.php';
require_once __DIR__ . '/StorageDeviceController.php';
require_once __DIR__ . '/StorageDeviceGUI.php';

require_once __DIR__ . '/ResourceEntity.php';
require_once __DIR__ . '/ResourceDTO.php';
require_once __DIR__ . '/ResourceService.php';
require_once __DIR__ . '/ResourceController.php';
require_once __DIR__ . '/ResourceGUI.php';

require_once __DIR__ . '/TaskEntity.php';
require_once __DIR__ . '/TaskDTO.php';
require_once __DIR__ . '/TaskService.php';
require_once __DIR__ . '/TaskController.php';
require_once __DIR__ . '/TaskGUI.php';

require_once __DIR__ . '/PerformanceRecord.php';
require_once __DIR__ . '/FaultRecord.php';
require_once __DIR__ . '/MigrationRecord.php';
require_once __DIR__ . '/MonitorDTO.php';
require_once __DIR__ . '/MonitoringService.php';
require_once __DIR__ . '/MonitoringController.php';

/**
 * 构建全部业务服务
 * @param array $config 配置项，可覆盖日志路径、加密密钥、权限点、告警阈值
 * @return array
 */
function buildServices(array $config = []) {
    $config = array_merge([
        'logFile'     => __DIR__ . '/../runtime/app.log',
        'auditFile'   => __DIR__ . '/../runtime/audit.log',
        'encryptKey'  => 'storage-scheduling-demo-key',
        'role'        => 'admin',
        'permissions' => [
            'add_device', 'delete_device', 'update_device', 'search_device',
            'import_device', 'export_device', 'remove_device',
            'add_resource', 'delete_resource', 'update_resource', 'search_resources',
            'import_resources', 'export_resources', 'remove_resource', 'associate_resources',
            'add_task', 'delete_task', 'update_task', 'search_tasks', 'execute_task',
            'collect_performance', 'handle_fault', 'data_migration', 'config_system'
        ],
        'threshold'   => ['usageRate' => 85.0, 'responseTime' => 200.0]
    ], $config);

    $runtimeDir = dirname($config['logFile']);
    if (!is_dir($runtimeDir)) {
        @mkdir($runtimeDir, 0777, true);
    }

    $cache = new Cache();
    $logger = new Logger($config['logFile']);
    $permissionManager = new PermissionManager($config['permissions'], $config['role']);
    $encryptor = new Encryptor($config['encryptKey']);
    $auditor = new Auditor($config['auditFile'], 'admin');
    $validator = new InputValidator();

    return [
        'cache'        => $cache,
        'logger'       => $logger,
        'permission'   => $permissionManager,
        'encryptor'    => $encryptor,
        'auditor'      => $auditor,
        'validator'    => $validator,
        'deviceService'   => new StorageDeviceService($logger, $cache, $permissionManager, $encryptor),
        'resourceService' => new ResourceService($cache, $logger, $permissionManager, $auditor, $encryptor),
        'taskService'     => new TaskService($cache, $logger, $permissionManager, $auditor),
        'monitoringService' => new MonitoringService($cache, $logger, $permissionManager, $auditor, $config['threshold'])
    ];
}
