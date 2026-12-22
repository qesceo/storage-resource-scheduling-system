<?php
class ResourceDTO {
    public $resource;
    public $message;
    public $success;

    public function __construct($resource, $message, $success) {
        $this->resource = $resource;
        $this->message = $message;
        $this->success = $success;
    }
}
?>
