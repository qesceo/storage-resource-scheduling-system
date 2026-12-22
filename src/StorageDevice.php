<?php
class StorageDevice {
    private $deviceName;
    private $deviceModel;
    private $deviceManufacturer;
    private $deviceCapacity;
    private $deviceStatus;
    private $deviceLocation;
    private $maintenanceResponsible;

    public function __construct($deviceName, $deviceModel, $deviceManufacturer, $deviceCapacity, $deviceStatus, $deviceLocation, $maintenanceResponsible) {
        $this->deviceName = $deviceName;
        $this->deviceModel = $deviceModel;
        $this->deviceManufacturer = $deviceManufacturer;
        $this->deviceCapacity = $deviceCapacity;
        $this->deviceStatus = $deviceStatus;
        $this->deviceLocation = $deviceLocation;
        $this->maintenanceResponsible = $maintenanceResponsible;
    }

    public function getDeviceName() { return $this->deviceName; }
    public function getDeviceModel() { return $this->deviceModel; }
    public function getDeviceManufacturer() { return $this->deviceManufacturer; }
    public function getDeviceCapacity() { return $this->deviceCapacity; }
    public function getDeviceStatus() { return $this->deviceStatus; }
    public function getDeviceLocation() { return $this->deviceLocation; }
    public function getMaintenanceResponsible() { return $this->maintenanceResponsible; }

    public function setDeviceName($deviceName) { $this->deviceName = $deviceName; }
    public function setDeviceModel($deviceModel) { $this->deviceModel = $deviceModel; }
    public function setDeviceManufacturer($deviceManufacturer) { $this->deviceManufacturer = $deviceManufacturer; }
    public function setDeviceCapacity($deviceCapacity) { $this->deviceCapacity = $deviceCapacity; }
    public function setDeviceStatus($deviceStatus) { $this->deviceStatus = $deviceStatus; }
    public function setDeviceLocation($deviceLocation) { $this->deviceLocation = $deviceLocation; }
    public function setMaintenanceResponsible($maintenanceResponsible) { $this->maintenanceResponsible = $maintenanceResponsible; }
}
?>
