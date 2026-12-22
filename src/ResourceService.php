<?php
require_once 'ResourceEntity.php';
require_once 'ResourceDTO.php';

class ResourceService {
    private $resources = [];
    private $cache;
    private $logger;
    private $permissionManager;
    private $auditor;
    private $encryptor;

    public function __construct($cache, $logger, $permissionManager, $auditor, $encryptor) {
        $this->cache = $cache;
        $this->logger = $logger;
        $this->permissionManager = $permissionManager;
        $this->auditor = $auditor;
        $this->encryptor = $encryptor;
    }

    public function addResource(ResourceEntity $resource) {
        if (!$this->permissionManager->checkPermission('add_resource')) {
            return new ResourceDTO(null, '没有新增资源的权限', false);
        }
        $this->resources[] = $resource;
        $this->cache->set('resources', $this->resources);
        $this->logger->log('新增资源: ' . $resource->resourceName);
        $this->auditor->audit('新增资源', $resource->resourceName);
        return new ResourceDTO($resource, '资源新增成功', true);
    }

    public function deleteResource($identifier) {
        if (!$this->permissionManager->checkPermission('delete_resource')) {
            return new ResourceDTO(null, '没有删除资源的权限', false);
        }
        foreach ($this->resources as $key => $resource) {
            if ($resource->resourceIdentifier === $identifier) {
                unset($this->resources[$key]);
                $this->cache->set('resources', $this->resources);
                $this->logger->log('删除资源: ' . $resource->resourceName);
                $this->auditor->audit('删除资源', $resource->resourceName);
                return new ResourceDTO($resource, '资源删除成功', true);
            }
        }
        return new ResourceDTO(null, '未找到指定资源', false);
    }

    public function updateResource(ResourceEntity $resource) {
        if (!$this->permissionManager->checkPermission('update_resource')) {
            return new ResourceDTO(null, '没有修改资源的权限', false);
        }
        foreach ($this->resources as $key => $existingResource) {
            if ($existingResource->resourceIdentifier === $resource->resourceIdentifier) {
                $this->resources[$key] = $resource;
                $this->cache->set('resources', $this->resources);
                $this->logger->log('修改资源: ' . $resource->resourceName);
                $this->auditor->audit('修改资源', $resource->resourceName);
                return new ResourceDTO($resource, '资源修改成功', true);
            }
        }
        return new ResourceDTO(null, '未找到指定资源', false);
    }

    public function searchResources($conditions) {
        if (!$this->permissionManager->checkPermission('search_resources')) {
            return new ResourceDTO(null, '没有查询资源的权限', false);
        }
        $result = [];
        foreach ($this->resources as $resource) {
            $match = true;
            foreach ($conditions as $key => $value) {
                if ($resource->$key !== $value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                $result[] = $resource;
            }
        }
        $this->logger->log('查询资源，条件: ' . json_encode($conditions));
        $this->auditor->audit('查询资源', json_encode($conditions));
        return new ResourceDTO($result, '资源查询成功', true);
    }

    public function getResourcesByPage($page, $pageSize) {
        if (!$this->permissionManager->checkPermission('search_resources')) {
            return new ResourceDTO(null, '没有查询资源的权限', false);
        }
        $start = ($page - 1) * $pageSize;
        $end = $start + $pageSize;
        $result = array_slice($this->resources, $start, $pageSize);
        $this->logger->log('分页查询资源，第 ' . $page . ' 页，每页 ' . $pageSize . ' 条');
        $this->auditor->audit('分页查询资源', '第 ' . $page . ' 页，每页 ' . $pageSize . ' 条');
        return new ResourceDTO($result, '资源分页查询成功', true);
    }

    public function importResourcesFromExcel($filePath) {
        if (!$this->permissionManager->checkPermission('import_resources')) {
            return new ResourceDTO(null, '没有导入资源的权限', false);
        }
        $importedResources = [];
        foreach ($importedResources as $resourceData) {
            $resource = new ResourceEntity(
                $resourceData['name'],
                $resourceData['type'],
                $resourceData['capacity'],
                $resourceData['date'],
                $resourceData['user'],
                $resourceData['status'],
                $resourceData['purpose'],
                $resourceData['identifier'],
                $resourceData['remark']
            );
            $this->resources[] = $resource;
        }
        $this->cache->set('resources', $this->resources);
        $this->logger->log('从 Excel 导入资源: ' . count($importedResources) . ' 条');
        $this->auditor->audit('从 Excel 导入资源', count($importedResources) . ' 条');
        return new ResourceDTO($importedResources, '资源导入成功', true);
    }

    public function exportResourcesToExcel() {
        if (!$this->permissionManager->checkPermission('export_resources')) {
            return new ResourceDTO(null, '没有导出资源的权限', false);
        }
        $exportedData = [];
        foreach ($this->resources as $resource) {
            $exportedData[] = [
                'name' => $resource->resourceName,
                'type' => $resource->resourceType,
                'capacity' => $resource->resourceCapacity,
                'date' => $resource->allocationDate,
                'user' => $resource->allocatedUser,
                'status' => $resource->resourceStatus,
                'purpose' => $resource->allocationPurpose,
                'identifier' => $resource->resourceIdentifier,
                'remark' => $resource->allocationRemark
            ];
        }
        $this->logger->log('导出资源到 Excel 文件');
        $this->auditor->audit('导出资源到 Excel 文件', count($this->resources) . ' 条');
        return new ResourceDTO($exportedData, '资源导出成功', true);
    }

    public function removeResource($identifier) {
        if (!$this->permissionManager->checkPermission('remove_resource')) {
            return new ResourceDTO(null, '没有移除资源的权限', false);
        }
        foreach ($this->resources as $key => $resource) {
            if ($resource->resourceIdentifier === $identifier) {
                unset($this->resources[$key]);
                $this->cache->set('resources', $this->resources);
                $this->logger->log('移除资源: ' . $resource->resourceName);
                $this->auditor->audit('移除资源', $resource->resourceName);
                return new ResourceDTO($resource, '资源移除成功', true);
            }
        }
        return new ResourceDTO(null, '未找到指定资源', false);
    }

    public function associateResource($identifier1, $identifier2) {
        if (!$this->permissionManager->checkPermission('associate_resources')) {
            return new ResourceDTO(null, '没有关联资源的权限', false);
        }
        $resource1 = null;
        $resource2 = null;
        foreach ($this->resources as $resource) {
            if ($resource->resourceIdentifier === $identifier1) {
                $resource1 = $resource;
            }
            if ($resource->resourceIdentifier === $identifier2) {
                $resource2 = $resource;
            }
        }
        if ($resource1 && $resource2) {
            $this->logger->log('关联资源: ' . $resource1->resourceName . ' 和 ' . $resource2->resourceName);
            $this->auditor->audit('关联资源', $resource1->resourceName . ' 和 ' . $resource2->resourceName);
            return new ResourceDTO([$resource1, $resource2], '资源关联成功', true);
        }
        return new ResourceDTO(null, '未找到指定资源', false);
    }
}
?>
