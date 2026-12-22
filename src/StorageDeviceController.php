<?php
class StorageDeviceController {
    private $service;
    private $validator;

    public function __construct($service, $validator) {
        $this->service = $service;
        $this->validator = $validator;
    }

    public function addDeviceAction() {
        $deviceDTO = new StorageDeviceDTO(
            $_POST['deviceName'],
            $_POST['deviceModel'],
            $_POST['deviceManufacturer'],
            $_POST['deviceCapacity'],
            $_POST['deviceStatus'],
            $_POST['deviceLocation'],
            $_POST['maintenanceResponsible']
        );
        if(!$this->validator->validate($deviceDTO)){
            return ['status'=>'error','message'=>'Invalid input'];
        }
        $device = $deviceDTO->toEntity();
        try{
            $this->service->addDevice($device);
            return ['status'=>'success','message'=>'Device added successfully'];
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function deleteDeviceAction() {
        $deviceName = $_POST['deviceName'];
        try{
            if($this->service->deleteDevice($deviceName)){
                return ['status'=>'success','message'=>'Device deleted successfully'];
            }else{
                return ['status'=>'error','message'=>'Device not found'];
            }
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function updateDeviceAction() {
        $deviceName = $_POST['deviceName'];
        $newDeviceDTO = new StorageDeviceDTO(
            $_POST['newDeviceName'],
            $_POST['newDeviceModel'],
            $_POST['newDeviceManufacturer'],
            $_POST['newDeviceCapacity'],
            $_POST['newDeviceStatus'],
            $_POST['newDeviceLocation'],
            $_POST['newMaintenanceResponsible']
        );
        if(!$this->validator->validate($newDeviceDTO)){
            return ['status'=>'error','message'=>'Invalid input'];
        }
        $newDevice = $newDeviceDTO->toEntity();
        try{
            if($this->service->updateDevice($deviceName,$newDevice)){
                return ['status'=>'success','message'=>'Device updated successfully'];
            }else{
                return ['status'=>'error','message'=>'Device not found'];
            }
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function searchDevicesAction() {
        $conditions = $_POST;
        try{
            $result = $this->service->searchDevices($conditions);
            return ['status'=>'success','data'=>$result];
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function getDevicesByPageAction() {
        $page = $_POST['page'];
        $pageSize = $_POST['pageSize'];
        try{
            $result = $this->service->getDevicesByPage($page,$pageSize);
            return ['status'=>'success','data'=>$result];
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function importDevicesAction() {
        $filePath = $_FILES['file']['tmp_name'];
        try{
            if($this->service->importDevicesFromExcel($filePath)){
                return ['status'=>'success','message'=>'Devices imported successfully'];
            }else{
                return ['status'=>'error','message'=>'Import failed'];
            }
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function exportDevicesAction() {
        try{
            if($this->service->exportDevicesToExcel()){
                return ['status'=>'success','message'=>'Devices exported successfully'];
            }else{
                return ['status'=>'error','message'=>'Export failed'];
            }
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }

    public function removeDeviceAction() {
        $deviceName = $_POST['deviceName'];
        try{
            if($this->service->removeDevice($deviceName)){
                return ['status'=>'success','message'=>'Device removed successfully'];
            }else{
                return ['status'=>'error','message'=>'Device not found'];
            }
        }catch(Exception $e){
            return ['status'=>'error','message'=>$e->getMessage()];
        }
    }
}
?>
