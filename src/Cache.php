<?php
class Cache {
    private $cache = [];

    public function set($key, $value) {
        $this->cache[$key] = $value;
    }

    public function get($key) {
        return isset($this->cache[$key]) ? $this->cache[$key] : null;
    }

    public function clear() {
        $this->cache = [];
    }
}
?>
