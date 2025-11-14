<?php
class Auth {
    private $conn;
    private $db;
    private $use_database = false; // false для тестирования, true для продакшена

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function authenticate($api_key) {
        if (empty($api_key)) {
            return false;
        }

        // РЕЖИМ ТЕСТИРОВАНИЯ - простой массив
        if (!$this->use_database) {
            $valid_keys = [
                'test_key_12345',
                'another_test_key_67890', 
                'my_secret_api_key'
            ];
            return in_array($api_key, $valid_keys);
        }
        // РЕЖИМ ПРОДАКШЕН - проверка из БД
        else {
            $query = "SELECT * FROM api_keys WHERE is_active = TRUE";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (password_verify($api_key, $row['api_key'])) {
                    return true;
                }
            }
            return false;
        }
    }

    public function getApiKeyFromHeader() {
        $headers = getallheaders();
        
        if (isset($headers['X-API-Key'])) {
            return $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            return $headers['x-api-key'];
        } elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
            return $_SERVER['HTTP_X_API_KEY'];
        }
        
        return null;
    }
}
?>