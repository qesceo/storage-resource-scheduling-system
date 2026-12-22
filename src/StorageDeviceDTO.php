<?php
class StorageDeviceDTO {
    public $deviceName;
    public $deviceModel;
    public $deviceManufacturer;
    public $deviceCapacity;
    public $deviceStatus;
    public $deviceLocation;
    public $maintenanceResponsible;

    public function __construct($deviceName, $deviceModel, $deviceManufacturer, $deviceCapacity, $deviceStatus, $deviceLocation, $maintenanceResponsible) {
        $this->deviceName = $deviceName;
        $this->deviceModel = $deviceModel;
        $this->deviceManufacturer = $deviceManufacturer;
        $this->deviceCapacity = $deviceCapacity;
        $this->deviceStatus = $deviceStatus;
        $this->deviceLocation = $deviceLocation;
        $this->maintenanceResponsible = $maintenanceResponsible;
    }

    public function toEntity(){
        return new StorageDevice(
            $this->deviceName,
            $this->deviceModel,
            $this->deviceManufacturer,
            $this->deviceCapacity,
            $this->deviceStatus,
            $this->deviceLocation,
            $this->maintenanceResponsible
        );
    }
}
?>
