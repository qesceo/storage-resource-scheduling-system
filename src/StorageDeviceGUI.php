<?php
class StorageDeviceGUI {
    public function showDeviceList($devices) {
        $html = '<table>';
        $html .= '<tr><th>Device Name</th><th>Device Model</th><th>Device Manufacturer</th><th>Device Capacity</th><th>Device Status</th><th>Device Location</th><th>Maintenance Responsible</th></tr>';
        foreach ($devices as $device) {
            $html .= '<tr>';
            $html .= '<td>' . $device->getDeviceName() . '</td>';
            $html .= '<td>' . $device->getDeviceModel() . '</td>';
            $html .= '<td>' . $device->getDeviceManufacturer() . '</td>';
            $html .= '<td>' . $device->getDeviceCapacity() . '</td>';
            $html .= '<td>' . $device->getDeviceStatus() . '</td>';
            $html .= '<td>' . $device->getDeviceLocation() . '</td>';
            $html .= '<td>' . $device->getMaintenanceResponsible() . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';
        return $html;
    }

    public function showAddDeviceForm() {
        $html = '<form method="post">';
        $html .= '<label for="deviceName">Device Name:</label>';
        $html .= '<input type="text" id="deviceName" name="deviceName"><br>';
        $html .= '<label for="deviceModel">Device Model:</label>';
        $html .= '<input type="text" id="deviceModel" name="deviceModel"><br>';
        $html .= '<label for="deviceManufacturer">Device Manufacturer:</label>';
        $html .= '<input type="text" id="deviceManufacturer" name="deviceManufacturer"><br>';
        $html .= '<label for="deviceCapacity">Device Capacity:</label>';
        $html .= '<input type="text" id="deviceCapacity" name="deviceCapacity"><br>';
        $html .= '<label for="deviceStatus">Device Status:</label>';
        $html .= '<input type="text" id="deviceStatus" name="deviceStatus"><br>';
        $html .= '<label for="deviceLocation">Device Location:</label>';
        $html .= '<input type="text" id="deviceLocation" name="deviceLocation"><br>';
        $html .= '<label for="maintenanceResponsible">Maintenance Responsible:</label>';
        $html .= '<input type="text" id="maintenanceResponsible" name="maintenanceResponsible"><br>';
        $html .= '<input type="submit" value="Add Device">';
        $html .= '</form>';
        return $html;
    }

    public function showDeleteDeviceForm() {
        $html = '<form method="post">';
        $html .= '<label for="deviceName">Device Name:</label>';
        $html .= '<input type="text" id="deviceName" name="deviceName"><br>';
        $html .= '<input type="submit" value="Delete Device">';
        $html .= '</form>';
        return $html;
    }

    public function showUpdateDeviceForm() {
        $html = '<form method="post">';
        $html .= '<label for="deviceName">Device Name to Update:</label>';
        $html .= '<input type="text" id="deviceName" name="deviceName"><br>';
        $html .= '<label for="newDeviceName">New Device Name:</label>';
        $html .= '<input type="text" id="newDeviceName" name="newDeviceName"><br>';
        $html .= '<label for="newDeviceModel">New Device Model:</label>';
        $html .= '<input type="text" id="newDeviceModel" name="newDeviceModel"><br>';
        $html .= '<label for="newDeviceManufacturer">New Device Manufacturer:</label>';
        $html .= '<input type="text" id="newDeviceManufacturer" name="newDeviceManufacturer"><br>';
        $html .= '<label for="newDeviceCapacity">New Device Capacity:</label>';
        $html .= '<input type="text" id="newDeviceCapacity" name="newDeviceCapacity"><br>';
        $html .= '<label for="newDeviceStatus">New Device Status:</label>';
        $html .= '<input type="text" id="newDeviceStatus" name="newDeviceStatus"><br>';
        $html .= '<label for="newDeviceLocation">New Device Location:</label>';
        $html .= '<input type="text" id="newDeviceLocation" name="newDeviceLocation"><br>';
        $html .= '<label for="newMaintenanceResponsible">New Maintenance Responsible:</label>';
        $html .= '<input type="text" id="newMaintenanceResponsible" name="newMaintenanceResponsible"><br>';
        $html .= '<input type="submit" value="Update Device">';
        $html .= '</form>';
        return $html;
    }

    public function showSearchDevicesForm() {
        $html = '<form method="post">';
        $html .= '<label for="deviceName">Device Name:</label>';
        $html .= '<input type="text" id="deviceName" name="deviceName"><br>';
        $html .= '<label for="deviceModel">Device Model:</label>';
        $html .= '<input type="text" id="deviceModel" name="deviceModel"><br>';
        $html .= '<label for="deviceManufacturer">Device Manufacturer:</label>';
        $html .= '<input type="text" id="deviceManufacturer" name="deviceManufacturer"><br>';
        $html .= '<label for="deviceCapacity">Device Capacity:</label>';
        $html .= '<input type="text" id="deviceCapacity" name="deviceCapacity"><br>';
        $html .= '<label for="deviceStatus">Device Status:</label>';
        $html .= '<input type="text" id="deviceStatus" name="deviceStatus"><br>';
        $html .= '<label for="deviceLocation">Device Location:</label>';
        $html .= '<input type="text" id="deviceLocation" name="deviceLocation"><br>';
        $html .= '<label for="maintenanceResponsible">Maintenance Responsible:</label>';
        $html .= '<input type="text" id="maintenanceResponsible" name="maintenanceResponsible"><br>';
        $html .= '<input type="submit" value="Search Devices">';
        $html .= '</form>';
        return $html;
    }

    public function showGetDevicesByPageForm() {
        $html = '<form method="post">';
        $html .= '<label for="page">Page:</label>';
        $html .= '<input type="text" id="page" name="page"><br>';
        $html .= '<label for="pageSize">Page Size:</label>';
        $html .= '<input type="text" id="pageSize" name="pageSize"><br>';
        $html .= '<input type="submit" value="Get Devices by Page">';
        $html .= '</form>';
        return $html;
    }

    public function showImportDevicesForm() {
        $html = '<form method="post" enctype="multipart/form-data">';
        $html .= '<label for="file">Select Excel File:</label>';
        $html .= '<input type="file" id="file" name="file"><br>';
        $html .= '<input type="submit" value="Import Devices">';
        $html .= '</form>';
        return $html;
    }

    public function showExportDevicesForm() {
        $html = '<form method="post">';
        $html .= '<input type="submit" value="Export Devices">';
        $html .= '</form>';
        return $html;
    }

    public function showRemoveDeviceForm() {
        $html = '<form method="post">';
        $html .= '<label for="deviceName">Device Name:</label>';
        $html .= '<input type="text" id="deviceName" name="deviceName"><br>';
        $html .= '<input type="submit" value="Remove Device">';
        $html .= '</form>';
        return $html;
    }
}
?>
