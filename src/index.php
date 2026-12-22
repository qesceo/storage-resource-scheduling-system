<?php
/**
 * Web 入口文件（Slim 4）
 * 启动方式：composer install 之后执行 php -S 127.0.0.1:8000 -t src
 */

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    die('未找到 Composer 依赖，请先在项目根目录执行：composer install');
}
require $autoload;
require __DIR__ . '/bootstrap.php';

$services = buildServices();

$deviceService = $services['deviceService'];
$resourceService = $services['resourceService'];
$taskService = $services['taskService'];
$monitoringService = $services['monitoringService'];

$deviceGUI = new StorageDeviceGUI();
$resourceGUI = new ResourceGUI();
$taskGUI = new TaskGUI();

/** 简易布局：所有页面共用 */
function layout($title, $body) {
    return '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">'
        . '<title>' . htmlspecialchars($title) . ' - 计算机存储资源调度系统</title>'
        . '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">'
        . '</head><body><div class="container mt-4">'
        . '<h3 class="mb-4">计算机存储资源调度系统</h3>'
        . '<ul class="nav nav-pills mb-4">'
        . '<li class="nav-item"><a class="nav-link" href="/">资源总览</a></li>'
        . '<li class="nav-item"><a class="nav-link" href="/devices">存储设备</a></li>'
        . '<li class="nav-item"><a class="nav-link" href="/resources">资源分配</a></li>'
        . '<li class="nav-item"><a class="nav-link" href="/tasks">任务调度</a></li>'
        . '<li class="nav-item"><a class="nav-link" href="/faults">故障预警</a></li>'
        . '<li class="nav-item"><a class="nav-link" href="/migrations">数据迁移</a></li>'
        . '</ul>'
        . '<div class="card"><div class="card-body">' . $body . '</div></div>'
        . '</div></body></html>';
}

function html(Response $response, $content, $status = 200) {
    $response->getBody()->write($content);
    return $response->withHeader('Content-Type', 'text/html; charset=utf-8')->withStatus($status);
}

function jsonOut(Response $response, $dto, $status = 200) {
    $response->getBody()->write($dto->toJson());
    return $response->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
}

$app = \Slim\Factory\AppFactory::create();

/* ---------- 资源总览 ---------- */
$app->get('/', function (Request $request, Response $response) use ($deviceService, $resourceService, $monitoringService) {
    $devices = $deviceService->searchDevices([]);
    $resources = $resourceService->searchResources([]);
    $overview = $monitoringService->getStorageOverview($devices, $resources->resource);
    $data = $overview->data;
    $body = '<h5>存储资源总览</h5><table class="table table-sm">'
        . '<tr><th>设备数量</th><td>' . $data['deviceCount'] . '</td></tr>'
        . '<tr><th>总容量</th><td>' . $data['totalCapacity'] . ' GB</td></tr>'
        . '<tr><th>已分配容量</th><td>' . $data['allocated'] . ' GB</td></tr>'
        . '<tr><th>剩余容量</th><td>' . $data['remaining'] . ' GB</td></tr>'
        . '<tr><th>使用率</th><td>' . $data['usageRate'] . ' %</td></tr>'
        . '<tr><th>未关闭故障</th><td>' . $data['openFaultCount'] . ' 条</td></tr>'
        . '</table>';
    return html($response, layout('资源总览', $body));
});

/* ---------- 存储设备 ---------- */
$app->get('/devices', function (Request $request, Response $response) use ($deviceService, $deviceGUI) {
    $devices = $deviceService->searchDevices([]);
    $body = '<h5>存储设备列表</h5>' . $deviceGUI->showDeviceList($devices)
        . '<hr><h6>新增设备</h6>' . $deviceGUI->showAddDeviceForm();
    return html($response, layout('存储设备', $body));
});

$app->post('/devices', function (Request $request, Response $response) use ($services) {
    $controller = new StorageDeviceController($services['deviceService'], $services['validator']);
    $result = $controller->addDeviceAction();
    return jsonOut($response, new TaskDTO($result, $result['message'], $result['status'] === 'success'));
});

/* ---------- 资源分配 ---------- */
$app->get('/resources', function (Request $request, Response $response) use ($resourceService, $resourceGUI) {
    $result = $resourceService->searchResources([]);
    $body = '<h5>资源分配列表</h5>' . $resourceGUI->showResourceList($result->resource)
        . '<hr><h6>新增资源</h6>' . $resourceGUI->showAddResourceForm();
    return html($response, layout('资源分配', $body));
});

/* ---------- 任务调度 ---------- */
$app->get('/tasks', function (Request $request, Response $response) use ($taskService, $taskGUI) {
    $page = $taskService->getTasksByPage(1, 20);
    $body = '<h5>调度任务列表</h5>'
        . $taskGUI->showTaskList($page->data['rows'])
        . '<hr><h6>新增任务</h6>' . $taskGUI->showAddTaskForm()
        . '<hr><h6>调度队列</h6>' . $taskGUI->showQueueForm();
    return html($response, layout('任务调度', $body));
});

$app->post('/tasks', function (Request $request, Response $response) use ($services) {
    $controller = new TaskController($services['taskService']);
    $result = $controller->addTaskAction((array) $request->getParsedBody());
    return jsonOut($response, $result);
});

$app->get('/tasks/queue', function (Request $request, Response $response) use ($taskService, $taskGUI) {
    $strategy = $request->getQueryParams()['strategy'] ?? 'priority';
    $queue = $taskService->buildScheduleQueue($strategy);
    $body = '<h5>调度队列（策略：' . htmlspecialchars($strategy) . '）</h5>'
        . $taskGUI->showTaskList($queue->data);
    return html($response, layout('调度队列', $body));
});

$app->post('/tasks/{id}/execute', function (Request $request, Response $response, array $args) use ($services) {
    $controller = new TaskController($services['taskService']);
    return jsonOut($response, $controller->executeTaskAction($args['id']));
});

/* ---------- 故障预警 ---------- */
$app->get('/faults', function (Request $request, Response $response) use ($monitoringService) {
    $faults = $monitoringService->listFaults([])->data;
    $rows = '';
    foreach ($faults as $fault) {
        $rows .= '<tr><td>' . htmlspecialchars($fault['faultId']) . '</td>'
            . '<td>' . htmlspecialchars($fault['deviceName']) . '</td>'
            . '<td>' . htmlspecialchars($fault['level']) . '</td>'
            . '<td>' . htmlspecialchars($fault['description']) . '</td>'
            . '<td>' . htmlspecialchars($fault['solution']) . '</td>'
            . '<td>' . htmlspecialchars($fault['status']) . '</td></tr>';
    }
    $body = '<h5>故障预警列表</h5><table class="table table-sm"><tr><th>故障编号</th>'
        . '<th>设备</th><th>级别</th><th>描述</th><th>处理方案</th><th>状态</th></tr>'
        . ($rows === '' ? '<tr><td colspan="6">暂无故障记录</td></tr>' : $rows)
        . '</table>';
    return html($response, layout('故障预警', $body));
});

$app->post('/monitor/collect', function (Request $request, Response $response) use ($services) {
    $controller = new MonitoringController($services['monitoringService']);
    return jsonOut($response, $controller->collectPerformanceAction((array) $request->getParsedBody()));
});

/* ---------- 数据迁移 ---------- */
$app->get('/migrations', function (Request $request, Response $response) use ($monitoringService) {
    $list = $monitoringService->listMigrations()->data;
    $rows = '';
    foreach ($list as $m) {
        $rows .= '<tr><td>' . htmlspecialchars($m['migrationId']) . '</td>'
            . '<td>' . htmlspecialchars($m['sourceDevice']) . '</td>'
            . '<td>' . htmlspecialchars($m['targetDevice']) . '</td>'
            . '<td>' . htmlspecialchars($m['dataSize']) . '</td>'
            . '<td>' . htmlspecialchars($m['status']) . '</td></tr>';
    }
    $body = '<h5>数据迁移任务</h5><table class="table table-sm">'
        . '<tr><th>迁移编号</th><th>源设备</th><th>目标设备</th><th>数据量(GB)</th><th>状态</th></tr>'
        . ($rows === '' ? '<tr><td colspan="5">暂无迁移任务</td></tr>' : $rows)
        . '</table>';
    return html($response, layout('数据迁移', $body));
});

$app->post('/migrations', function (Request $request, Response $response) use ($services) {
    $controller = new MonitoringController($services['monitoringService']);
    return jsonOut($response, $controller->createMigrationAction((array) $request->getParsedBody()));
});

$app->post('/migrations/{id}/run', function (Request $request, Response $response, array $args) use ($services) {
    $controller = new MonitoringController($services['monitoringService']);
    return jsonOut($response, $controller->runMigrationAction($args['id']));
});

$app->run();
