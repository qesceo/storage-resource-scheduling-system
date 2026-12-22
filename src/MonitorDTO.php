<?php
/**
 * 监控模块统一返回对象
 */
class MonitorDTO {
    public $data;
    public $message;
    public $success;

    public function __construct($data, $message, $success) {
        $this->data = $data;
        $this->message = $message;
        $this->success = $success;
    }

    public function toJson() {
        return json_encode([
            'success' => $this->success,
            'message' => $this->message,
            'data'    => $this->data
        ], JSON_UNESCAPED_UNICODE);
    }
}
