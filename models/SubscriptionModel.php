<?php
class SubscriptionModel {
    private $conn;
    private $table_name = "subscriptions";

    public $id;
    public $user_id;
    public $plan_name;
    public $start_date;
    public $end_date;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Получить все подписки
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Получить одну подписку по ID
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->user_id = $row['user_id'];
            $this->plan_name = $row['plan_name'];
            $this->start_date = $row['start_date'];
            $this->end_date = $row['end_date'];
            return true;
        }
        return false;
    }

    // Создать подписку
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET user_id=:user_id, plan_name=:plan_name, start_date=:start_date, end_date=:end_date";

        $stmt = $this->conn->prepare($query);

        // Очистка данных
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->plan_name = htmlspecialchars(strip_tags($this->plan_name));
        $this->start_date = htmlspecialchars(strip_tags($this->start_date));
        $this->end_date = htmlspecialchars(strip_tags($this->end_date));

        // Привязка параметров
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":plan_name", $this->plan_name);
        $stmt->bindParam(":start_date", $this->start_date);
        $stmt->bindParam(":end_date", $this->end_date);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Обновить подписку
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET user_id=:user_id, plan_name=:plan_name, start_date=:start_date, end_date=:end_date 
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Очистка данных
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->plan_name = htmlspecialchars(strip_tags($this->plan_name));
        $this->start_date = htmlspecialchars(strip_tags($this->start_date));
        $this->end_date = htmlspecialchars(strip_tags($this->end_date));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Привязка параметров
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":plan_name", $this->plan_name);
        $stmt->bindParam(":start_date", $this->start_date);
        $stmt->bindParam(":end_date", $this->end_date);
        $stmt->bindParam(":id", $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Удалить подписку
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>