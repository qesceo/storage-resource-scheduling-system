<?php
class Encryptor {
    private $key;

    public function __construct($key) {
        $this->key = $key;
    }

    public function encrypt($data) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes‑256‑cbc'));
        $encrypted = openssl_encrypt($data, 'aes‑256‑cbc', $this->key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    public function decrypt($encryptedData) {
        $encryptedData = base64_decode($encryptedData);
        $ivLength = openssl_cipher_iv_length('aes‑256‑cbc');
        $iv = substr($encryptedData, 0, $ivLength);
        $encrypted = substr($encryptedData, $ivLength);
        return openssl_decrypt($encrypted, 'aes‑256‑cbc', $this->key, 0, $iv);
    }
}
?>
