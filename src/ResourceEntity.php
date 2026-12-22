<?php
class ResourceEntity {
    public $resourceName;
    public $resourceType;
    public $resourceCapacity;
    public $allocationDate;
    public $allocatedUser;
    public $resourceStatus;
    public $allocationPurpose;
    public $resourceIdentifier;
    public $allocationRemark;

    public function __construct($name, $type, $capacity, $date, $user, $status, $purpose, $identifier, $remark) {
        $this->resourceName = $name;
        $this->resourceType = $type;
        $this->resourceCapacity = $capacity;
        $this->allocationDate = $date;
        $this->allocatedUser = $user;
        $this->resourceStatus = $status;
        $this->allocationPurpose = $purpose;
        $this->resourceIdentifier = $identifier;
        $this->allocationRemark = $remark;
    }
}
?>
