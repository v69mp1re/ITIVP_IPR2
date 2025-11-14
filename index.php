<?php
header("Content-Type: application/json; charset=UTF-8");

// Подключение файлов
include_once 'config/Database.php';
include_once 'config/Auth.php';
include_once 'models/SubscriptionModel.php';

// Инициализация базы данных и аутентификации
$database = new Database();
$db = $database->getConnection();
$auth = new Auth();

// CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, X-API-Key");

// Обработка preflight OPTIONS запроса
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ПРОВЕРКА АУТЕНТИФИКАЦИИ ДЛЯ ВСЕХ ЗАПРОСОВ
$api_key = $auth->getApiKeyFromHeader();
if (!$auth->authenticate($api_key)) {
    http_response_code(401);
    echo json_encode(array(
        "error" => true,
        "message" => "Доступ запрещен. Неверный или отсутствующий API ключ.",
        "hint" => "Используйте один из ключей: test_key_12345, another_test_key_67890, my_secret_api_key"
    ));
    exit;
}

// Парсинг URL для определения запрашиваемого ресурса
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', $path);

// Определение маршрута
$subscription_id = null;
$is_api_route = false;

// Ищем /api/subscriptions в URL
for ($i = 0; $i < count($path_parts); $i++) {
    if ($path_parts[$i] == 'api' && isset($path_parts[$i + 1]) && $path_parts[$i + 1] == 'subscriptions') {
        $is_api_route = true;
        if (isset($path_parts[$i + 2])) {
            $subscription_id = (int)$path_parts[$i + 2];
        }
        break;
    }
}

// Если это не API route, возвращаем информацию о API
if (!$is_api_route) {
    http_response_code(200);
    echo json_encode(array(
        "message" => "Subscription API is running!",
        "endpoints" => array(
            "GET /api/subscriptions" => "Get all subscriptions",
            "GET /api/subscriptions/{id}" => "Get subscription by ID", 
            "POST /api/subscriptions" => "Create new subscription",
            "PUT /api/subscriptions/{id}" => "Update subscription",
            "DELETE /api/subscriptions/{id}" => "Delete subscription"
        ),
        "authentication" => "Use X-API-Key header with one of: test_key_12345, another_test_key_67890"
    ));
    exit;
}

// Инициализация модели
$subscription = new SubscriptionModel($db);

// Обработка различных HTTP методов для API
switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if ($subscription_id) {
            // GET /api/subscriptions/{id}
            $subscription->id = $subscription_id;
            if ($subscription->readOne()) {
                $subscription_arr = array(
                    "id" => $subscription_id,
                    "user_id" => $subscription->user_id,
                    "plan_name" => $subscription->plan_name,
                    "start_date" => $subscription->start_date,
                    "end_date" => $subscription->end_date
                );
                http_response_code(200);
                echo json_encode($subscription_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Подписка не найдена."));
            }
        } else {
            // GET /api/subscriptions
            $stmt = $subscription->read();
            $num = $stmt->rowCount();
            
            if ($num > 0) {
                $subscriptions_arr = array();
                $subscriptions_arr["records"] = array();
                
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $subscription_item = array(
                        "id" => $row['id'],
                        "user_id" => $row['user_id'],
                        "plan_name" => $row['plan_name'],
                        "start_date" => $row['start_date'],
                        "end_date" => $row['end_date'],
                        "created_at" => $row['created_at']
                    );
                    array_push($subscriptions_arr["records"], $subscription_item);
                }
                
                http_response_code(200);
                echo json_encode($subscriptions_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Подписки не найдены."));
            }
        }
        break;
        
    case 'POST':
        // POST /api/subscriptions
        $data = json_decode(file_get_contents("php://input"));
        
        if ($data === null) {
            http_response_code(400);
            echo json_encode(array("message" => "Неверный JSON формат."));
            break;
        }
        
        // Валидация данных
        if (
            !empty($data->user_id) &&
            !empty($data->plan_name) &&
            !empty($data->start_date) &&
            !empty($data->end_date)
        ) {
            $subscription->user_id = $data->user_id;
            $subscription->plan_name = $data->plan_name;
            $subscription->start_date = $data->start_date;
            $subscription->end_date = $data->end_date;
            
            if ($subscription->create()) {
                http_response_code(201);
                echo json_encode(array("message" => "Подписка создана."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Невозможно создать подписку."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array(
                "message" => "Невозможно создать подписку. Данные неполные.",
                "required_fields" => ["user_id", "plan_name", "start_date", "end_date"]
            ));
        }
        break;
        
    case 'PUT':
        // PUT /api/subscriptions/{id}
        if ($subscription_id) {
            $data = json_decode(file_get_contents("php://input"));
            
            if ($data === null) {
                http_response_code(400);
                echo json_encode(array("message" => "Неверный JSON формат."));
                break;
            }
            
            // Валидация данных
            if (
                !empty($data->user_id) &&
                !empty($data->plan_name) &&
                !empty($data->start_date) &&
                !empty($data->end_date)
            ) {
                $subscription->id = $subscription_id;
                $subscription->user_id = $data->user_id;
                $subscription->plan_name = $data->plan_name;
                $subscription->start_date = $data->start_date;
                $subscription->end_date = $data->end_date;
                
                if ($subscription->update()) {
                    http_response_code(200);
                    echo json_encode(array("message" => "Подписка обновлена."));
                } else {
                    http_response_code(503);
                    echo json_encode(array("message" => "Невозможно обновить подписку."));
                }
            } else {
                http_response_code(400);
                echo json_encode(array(
                    "message" => "Невозможно обновить подписку. Данные неполные.",
                    "required_fields" => ["user_id", "plan_name", "start_date", "end_date"]
                ));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Не указан ID подписки."));
        }
        break;
        
    case 'DELETE':
        // DELETE /api/subscriptions/{id}
        if ($subscription_id) {
            $subscription->id = $subscription_id;
            
            if ($subscription->delete()) {
                http_response_code(200);
                echo json_encode(array("message" => "Подписка удалена."));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Невозможно удалить подписку."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Не указан ID подписки."));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Метод не разрешен."));
        break;
}
?>