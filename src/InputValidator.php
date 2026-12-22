<?php
class InputValidator {
    public function validate(StorageDeviceDTO $dto) {
        if (empty($dto->deviceName)
            || empty($dto->deviceModel)
            || empty($dto->deviceManufacturer)
            || empty($dto->deviceCapacity)
            || empty($dto->deviceStatus)
            || empty($dto->deviceLocation)
            || empty($dto->maintenanceResponsible)) {
            return false;
        }
        return true;
    }
}
?>
