<?php
/**
 * 权限管理器
 * 资源模块调用 checkPermission()，设备模块调用 hasPermission()，两者语义一致，这里统一保留，避免各模块重复改造。
 */
class PermissionManager {
    /** @var array 当前用户拥有的权限点，如 ['add_device', 'add_resource'] */
    private $permissions = [];

    /** @var string 当前用户角色，如 admin / operator / viewer */
    private $role = 'viewer';

    public function __construct($permissions = [], $role = 'viewer') {
        $this->permissions = is_array($permissions) ? $permissions : [];
        $this->role = $role;
    }

    public function hasPermission($permission) {
        if ($this->role === 'admin') {
            return true;
        }
        return in_array($permission, $this->permissions, true);
    }

    /** hasPermission 的别名，供资源等模块使用 */
    public function checkPermission($permission) {
        return $this->hasPermission($permission);
    }

    public function getRole() {
        return $this->role;
    }

    public function grant($permission) {
        if (!in_array($permission, $this->permissions, true)) {
            $this->permissions[] = $permission;
        }
    }

    public function revoke($permission) {
        $index = array_search($permission, $this->permissions, true);
        if ($index !== false) {
            unset($this->permissions[$index]);
            $this->permissions = array_values($this->permissions);
        }
    }
}
