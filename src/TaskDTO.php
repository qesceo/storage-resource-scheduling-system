<?php
/**
 * 调度任务数据传输对象，统一封装服务层返回结果
 */
class TaskDTO {
    /** @var mixed 业务数据 */
    public $data;
    /** @var string 提示信息 */
    public $message;
    /** @var bool 是否成功 */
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
            'data'    => is_array($this->data) ? $this->data : null
        ], JSON_UNESCAPED_UNICODE);
    }
}
