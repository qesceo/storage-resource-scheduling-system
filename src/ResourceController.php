<?php
require_once 'ResourceService.php';
require_once 'ResourceDTO.php';

class ResourceController {
    private $resourceService;

    public function __construct(ResourceService $resourceService) {
        $this->resourceService = $resourceService;
    }

    public function addResourceAction(ResourceEntity $resource) {
        return $this->resourceService->addResource($resource);
    }

    public function deleteResourceAction($identifier) {
        return $this->resourceService->deleteResource($identifier);
    }

    public function updateResourceAction(ResourceEntity $resource) {
        return $this->resourceService->updateResource($resource);
    }

    public function searchResourcesAction($conditions) {
        return $this->resourceService->searchResources($conditions);
    }

    public function getResourcesByPageAction($page, $pageSize) {
        return $this->resourceService->getResourcesByPage($page, $pageSize);
    }

    public function importResourcesFromExcelAction($filePath) {
        return $this->resourceService->importResourcesFromExcel($filePath);
    }

    public function exportResourcesToExcelAction() {
        return $this->resourceService->exportResourcesToExcel();
    }

    public function removeResourceAction($identifier) {
        return $this->resourceService->removeResource($identifier);
    }

    public function associateResourceAction($identifier1, $identifier2) {
        return $this->resourceService->associateResource($identifier1, $identifier2);
    }
}
?>
