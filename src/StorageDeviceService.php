<?php
require_once __DIR__ . '/StorageDevice.php';

/**
 * 存储设备管理业务层
 * 职责：设备增删改查、分页、Excel 导入导出、敏感字段加密存储、权限校验与日志记录
 */
class StorageDeviceService {
    /** @var array 加密后的设备数据 */
    private $storageDevices = [];
    private $logger;
    private $cache;
    private $permissionManager;
    private $encryptor;

    public function __construct($logger, $cache, $permissionManager, $encryptor) {
        $this->logger = $logger;
        $this->cache = $cache;
        $this->permissionManager = $permissionManager;
        $this->encryptor = $encryptor;
    }

    /** 新增设备 */
    public function addDevice(StorageDevice $device) {
        if (!$this->permissionManager->hasPermission('add_device')) {
            $this->logger->log('无新增设备权限');
            throw new Exception('无新增设备权限');
        }
        $this->storageDevices[] = $this->encryptDevice($device);
        $this->cache->clear();
        $this->logger->log('新增设备: ' . $device->getDeviceName());
        return true;
    }

    /** 删除设备（物理删除） */
    public function deleteDevice($deviceName) {
        if (!$this->permissionManager->hasPermission('delete_device')) {
            $this->logger->log('无删除设备权限');
            throw new Exception('无删除设备权限');
        }
        foreach ($this->storageDevices as $key => $device) {
            if ($this->decryptDevice($device)->getDeviceName() === $deviceName) {
                unset($this->storageDevices[$key]);
                $this->storageDevices = array_values($this->storageDevices);
                $this->cache->clear();
                $this->logger->log('删除设备: ' . $deviceName);
                return true;
            }
        }
        return false;
    }

    /** 修改设备 */
    public function updateDevice($deviceName, StorageDevice $newDevice) {
        if (!$this->permissionManager->hasPermission('update_device')) {
            $this->logger->log('无修改设备权限');
            throw new Exception('无修改设备权限');
        }
        foreach ($this->storageDevices as $key => $device) {
            if ($this->decryptDevice($device)->getDeviceName() === $deviceName) {
                $this->storageDevices[$key] = $this->encryptDevice($newDevice);
                $this->cache->clear();
                $this->logger->log('修改设备: ' . $deviceName);
                return true;
            }
        }
        return false;
    }

    /** 条件查询：按设备名/型号/状态等任意字段过滤，空条件表示查全部 */
    public function searchDevices(array $conditions = []) {
        if (!$this->permissionManager->hasPermission('search_device')) {
            $this->logger->log('无查询设备权限');
            throw new Exception('无查询设备权限');
        }
        $result = [];
        foreach ($this->storageDevices as $device) {
            $decrypted = $this->decryptDevice($device);
            $match = true;
            foreach ($conditions as $key => $value) {
                if ($value === '' || $value === null) {
                    continue;
                }
                $getter = 'get' . ucfirst($key);
                if (!method_exists($decrypted, $getter) || (string) $decrypted->$getter() !== (string) $value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                $result[] = $decrypted;
            }
        }
        return $result;
    }

    /** 分页查询 */
    public function getDevicesByPage($page, $pageSize) {
        if (!$this->permissionManager->hasPermission('search_device')) {
            $this->logger->log('无查询设备权限');
            throw new Exception('无查询设备权限');
        }
        $page = max(1, (int) $page);
        $pageSize = max(1, (int) $pageSize);
        $cacheKey = 'devices_page_' . $page . '_' . $pageSize;
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }
        $offset = ($page - 1) * $pageSize;
        $rows = array_slice($this->storageDevices, $offset, $pageSize);
        $data = [
            'total'     => count($this->storageDevices),
            'page'      => $page,
            'pageSize'  => $pageSize,
            'totalPage' => (int) ceil(count($this->storageDevices) / $pageSize),
            'rows'      => $this->decryptDevices($rows)
        ];
        $this->cache->set($cacheKey, $data);
        return $data;
    }

    /** 从 Excel 导入设备（预留 PhpSpreadsheet 接口） */
    public function importDevicesFromExcel($filePath) {
        if (!$this->permissionManager->hasPermission('import_device')) {
            $this->logger->log('无导入设备权限');
            throw new Exception('无导入设备权限');
        }
        $devices = $this->parseExcel($filePath);
        foreach ($devices as $device) {
            $this->addDevice($device);
        }
        $this->logger->log('从 Excel 导入设备 ' . count($devices) . ' 条');
        return true;
    }

    /** 导出设备到 Excel（预留 PhpSpreadsheet 接口） */
    public function exportDevicesToExcel() {
        if (!$this->permissionManager->hasPermission('export_device')) {
            $this->logger->log('无导出设备权限');
            throw new Exception('无导出设备权限');
        }
        $devices = $this->decryptDevices($this->storageDevices);
        $this->logger->log('导出设备 ' . count($devices) . ' 条');
        return $this->generateExcel($devices);
    }

    /** 下线设备（逻辑下架，保留历史记录） */
    public function removeDevice($deviceName) {
        if (!$this->permissionManager->hasPermission('remove_device')) {
            $this->logger->log('无下线设备权限');
            throw new Exception('无下线设备权限');
        }
        foreach ($this->storageDevices as $key => $device) {
            $decrypted = $this->decryptDevice($device);
            if ($decrypted->getDeviceName() === $deviceName) {
                $decrypted->setDeviceStatus('Removed');
                $this->storageDevices[$key] = $this->encryptDevice($decrypted);
                $this->cache->clear();
                $this->logger->log('下线设备: ' . $deviceName);
                return true;
            }
        }
        return false;
    }

    /* ---------------- 内部方法 ---------------- */

    private function encryptDevice(StorageDevice $device) {
        return $this->encryptor->encrypt(serialize($device));
    }

    private function decryptDevice($encryptedDevice) {
        return unserialize($this->encryptor->decrypt($encryptedDevice));
    }

    private function encryptDevices(array $devices) {
        return array_map([$this, 'encryptDevice'], $devices);
    }

    private function decryptDevices(array $encryptedDevices) {
        return array_map([$this, 'decryptDevice'], $encryptedDevices);
    }

    /** Excel 解析（原型阶段返回空数组，接入 PhpSpreadsheet 后实现） */
    private function parseExcel($filePath) {
        return [];
    }

    /** 导出数据整理（接入 PhpSpreadsheet 后写文件） */
    private function generateExcel(array $devices) {
        return array_map(function (StorageDevice $d) {
            return [
                'deviceName'             => $d->getDeviceName(),
                'deviceModel'            => $d->getDeviceModel(),
                'deviceManufacturer'     => $d->getDeviceManufacturer(),
                'deviceCapacity'         => $d->getDeviceCapacity(),
                'deviceStatus'           => $d->getDeviceStatus(),
                'deviceLocation'         => $d->getDeviceLocation(),
                'maintenanceResponsible' => $d->getMaintenanceResponsible()
            ];
        }, $devices);
    }
}
