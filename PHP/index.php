<?php
/**
 * Inn-Book SDK — точка приёма API Inn-Book без обращений к БД.
 *
 * Файл подключается напрямую как endpoint (как index.php шлюза OTA):
 * ключ точки, данные отелей и пути к файлам — в config.php,
 * каждый запрос и ответ пишутся в LOG_FILE.
 *
 * Вход: POST, Content-Type: application/json, заголовок Authorization: <API_KEY>.
 *
 * Авторизация отеля — блок auth. Набор параметров отель настраивает сам в ЛК
 * Inn-Book, это может быть любой набор ключ/значение. В SDK для примера взят
 * hotelkey, для нашего отеля он 1111: {"auth":{"hotelkey":"1111"}}
 * Эталонный набор для отеля лежит в HOTELS[...]['auth'] (config.php).
 *
 * Сопоставление (hid, номера, тарифы) сохраняется в MATCHING_FILE и дальше
 * используется в get_rooms (idInnBook, getSap). Формат файла:
 *    {"43450":{"hid":"innbook-43450","rooms":{"49":"room-1"},"rates":{"20":"rate-1"}}}
 *
 * 1) getConnect — проверка доступности точки (нужен только Authorization, auth не нужен):
 *    {"action":"getConnect"}
 *    {"status":"ok"}
 *
 * 2) getAuth — авторизация отеля по параметрам из ЛК:
 *    {"action":"getAuth","auth":{"hotelkey":"1111"}}
 *    {"status":"ok"}
 *
 * 3) get_rooms — номера и тарифы отеля для сопоставления
 *    (до createMatching: idInnBook = null и getSap пустой):
 *    {"action":"get_rooms","auth":{"hotelkey":"1111"}}
 *    {"rooms":[{"id":49,"name":"Standard","seats":2,"idInnBook":"room-1"}],
 *     "rates":[{"id":20,"name":"Невозвратный","idInnBook":"rate-1"}],
 *     "status":"ok","getSap":{"room":{"49":"room-1"},"rates":{"20":"rate-1"}}}
 *
 * 4) createMatching — сопоставление отеля, номеров и тарифов,
 *    результат сохраняется в MATCHING_FILE:
 *    {"action":"createMatching","auth":{"hotelkey":"1111"},"hid":"innbook-43450",
 *     "roomsArr":[{"idOta":"49","idInnBook":"room-1"}],
 *     "ratesArr":[{"idOta":"20","idInnBook":"rate-1"}]}
 *    {"status":"ok",
 *     "room_matching":{"room-1":{"status":"success"}},
 *     "rates_matching":{"rate-1":{"status":"success"}}}
 *
 * 5) updatePrice — загрузка цен:
 *    {"action":"updatePrice","auth":{"hotelkey":"1111"},
 *     "data":{"49":[{"rates_id":20,"seats":2,"prices":[{"date":"2026-03-01","price":1205}]}]}}
 *    {"status":"ok"}
 *
 * 6) availability — загрузка квоты (доступности):
 *    {"action":"availability","auth":{"hotelkey":"1111"},
 *     "data":{"49":[{"rates_id":20,"seats":2,"availability":[{"date":"2026-03-01","count":5}]}]}}
 *    {"status":"ok"}
 *
 * 7) updateHotel — команда полной синхронизации отеля:
 *    {"action":"updateHotel","auth":{"hotelkey":"1111"}}
 *    {"status":"ok"}
 *
 * 8) cancelIntegration — отключение интеграции и удаление сопоставления отеля:
 *    {"action":"cancelIntegration","auth":{"hotelkey":"1111"}}
 *    {"status":"ok"}
 *
 * 9) updateBooking — смена статуса брони:
 *    {"action":"updateBooking","auth":{"hotelkey":"1111"},"data":{"booking_id":123,"status":"cancelled"}}
 *    {"status":"ok"}
 *
 * Ошибки:
 *    неверный Authorization или auth    → HTTP 403 {"code":403,"message":"Authorisation Error"}
 *    нет action/битый JSON/нет data/auth → HTTP 408 {"code":408,"message":"incorrect data"}
 *    не удалось записать сопоставление  → HTTP 500 {"code":500,"message":"save error"}
 *
 * Локальная проверка:
 *    php -S 127.0.0.1:8099 -t .
 *    curl -s http://127.0.0.1:8099/index.php -H "Content-Type: application/json"
 *         -H "Authorization: <API_KEY>"
 *         -d "{\"action\":\"get_rooms\",\"auth\":{\"hotelkey\":\"1111\"}}"
 */

ini_set('error_reporting', 0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

define('INNBOOK_SDK', 1);
require_once __DIR__ . '/config.php';

$gateway = new InnBookGateway();
$gateway->run();

/**
 * Обработчик запросов Inn-Book: авторизация, роутинг по action, статические ответы, лог.
 */
class InnBookGateway
{
    /** @var array Текущий HTTP-запрос: ip, method, headers, body. */
    private $request = [];

    /** @var array Тело запроса после json_decode (для лога). */
    private $in = [];

    /** @var string ID отеля, определённого по параметрам авторизации. */
    private $hotelId = '';

    /** @var array Статика авторизованного отеля из HOTELS. */
    private $hotel = [];

    /**
     * Разбор запроса, авторизация и роутинг по action.
     */
    public function run()
    {
        $this->request = $this->readRequest();
        $in = json_decode($this->request['body'], true);
        $this->in = is_array($in) ? $in : ['raw' => $this->request['body']];

        if (!is_array($in) || empty($in['action'])) {
            $this->errors(408); // битый JSON или не передан action
        }

        $this->auth(isset($this->request['headers']['authorization']) ? $this->request['headers']['authorization'] : '');

        // Рукопожатие: Inn-Book проверяет доступность точки, auth отеля не нужен.
        if ($in['action'] === 'getConnect') {
            $this->dataRet(['status' => 'ok']);
        }

        $this->authHotel(isset($in['auth']) ? $in['auth'] : []);

        switch ($in['action']) {
            case 'getAuth':
                $this->getAuthHotel();
                break;
            case 'get_rooms':
                $this->getRooms();
                break;
            case 'createMatching':
                $this->createMatching($in);
                break;
            case 'updatePrice':
                $this->updatePrice($in);
                break;
            case 'availability':
                $this->availability($in);
                break;
            case 'updateHotel':
                $this->updateHotel();
                break;
            case 'cancelIntegration':
                $this->cancelIntegration();
                break;
            case 'updateBooking':
                $this->updateBooking($in);
                break;
            default:
                $this->errors(408);
        }
    }

    /**
     * Читает тело и заголовки запроса.
     *
     * @return array
     */
    private function readRequest()
    {
        $headers = [];
        if (function_exists('apache_request_headers')) {
            $headers = array_change_key_case((array) apache_request_headers(), CASE_LOWER);
        } else {
            foreach ($_SERVER as $name => $value) {
                if (strpos($name, 'HTTP_') === 0) {
                    $headers[str_replace('_', '-', strtolower(substr($name, 5)))] = $value;
                }
            }
        }

        return [
            'ip'      => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
            'method'  => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '',
            'headers' => $headers,
            'body'    => (string) file_get_contents('php://input'),
        ];
    }

    /**
     * Проверка ключа из заголовка Authorization.
     *
     * @param string $key
     */
    private function auth($key)
    {
        if (!hash_equals(API_KEY, (string) $key)) {
            $this->errors(403);
        }
    }

    /**
     * Авторизация отеля по блоку auth.
     *
     * Набор параметров отель задаёт сам в ЛК Inn-Book — это может быть любой
     * набор ключ/значение. Эталон для сравнения лежит в HOTELS[...]['auth']
     * (в примере hotelkey = 1111), сравнение идёт по всему набору целиком.
     *
     * @param array $auth
     */
    private function authHotel($auth)
    {
        $auth = is_array($auth) ? array_filter($auth, 'is_scalar') : [];
        if (!$auth) {
            $this->errors(408); // параметры авторизации не переданы
        }

        $auth = array_map('strval', $auth);
        ksort($auth);

        foreach (HOTELS as $hotelId => $hotel) {
            $expected = $hotel['auth'];
            ksort($expected);
            if ($auth === $expected) {
                $this->hotelId = (string) $hotelId;
                $this->hotel = $hotel;

                return;
            }
        }

        $this->errors(403); // параметры авторизации не совпали ни с одним отелем
    }

    /**
     * getAuth — отель уже авторизован в authHotel(), подтверждаем.
     */
    private function getAuthHotel()
    {
        $this->dataRet(['status' => 'ok']);
    }

    /**
     * get_rooms — номера и тарифы отеля + текущее сопоставление.
     */
    private function getRooms()
    {
        $sap = $this->getSap();

        $rooms = [];
        foreach ($this->hotel['rooms'] as $id => $room) {
            $rooms[] = [
                'id'        => $id,
                'name'      => $room['name'],
                'seats'     => $room['seats'],
                'idInnBook' => isset($sap['room'][$id]) ? $sap['room'][$id] : null,
            ];
        }

        $rates = [];
        foreach ($this->hotel['rates'] as $id => $rate) {
            $rates[] = [
                'id'        => $id,
                'name'      => $rate['name'],
                'idInnBook' => isset($sap['rates'][$id]) ? $sap['rates'][$id] : null,
            ];
        }

        $this->dataRet([
            'rooms'  => $rooms,
            'rates'  => $rates,
            'status' => 'ok',
            'getSap' => $sap,
        ]);
    }

    /**
     * Сопоставление отеля из MATCHING_FILE.
     *
     * @return array ['room' => [id_ota => idInnBook], 'rates' => [...]]
     */
    private function getSap()
    {
        $matching = $this->matchingAll();
        $matching = isset($matching[$this->hotelId]) ? $matching[$this->hotelId] : [];

        return [
            'room'  => isset($matching['rooms']) ? $matching['rooms'] : [],
            'rates' => isset($matching['rates']) ? $matching['rates'] : [],
        ];
    }

    /**
     * Всё сохранённое сопоставление из MATCHING_FILE.
     *
     * @return array
     */
    private function matchingAll()
    {
        $all = [];
        if (is_file(MATCHING_FILE)) {
            $all = json_decode((string) file_get_contents(MATCHING_FILE), true);
            $all = is_array($all) ? $all : [];
        }

        return $all;
    }

    /**
     * Записывает сопоставление в MATCHING_FILE.
     *
     * @param array $all
     */
    private function matchingSave($all)
    {
        $json = json_encode($all === [] ? new stdClass() : $all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (@file_put_contents(MATCHING_FILE, $json, LOCK_EX) === false) {
            $this->errors(500);
        }
    }

    /**
     * createMatching — проверка сопоставления отеля, номеров и тарифов.
     *
     * В рабочем варианте здесь сохраняется sapostav_ota и ставится задача
     * на синхронизацию отеля (queue_innbook_api + init), здесь — только ответ.
     *
     * @param array $in
     */
    /**
     * createMatching — сопоставление отеля, номеров и тарифов.
     *
     * Сопоставление сохраняется в MATCHING_FILE и дальше используется
     * в get_rooms/getSap. В рабочем варианте вместо файла — sapostav_ota
     * и задача на синхронизацию отеля (queue_innbook_api + init).
     *
     * @param array $in
     */
    private function createMatching($in)
    {
        $roomsArr = isset($in['roomsArr']) && is_array($in['roomsArr']) ? $in['roomsArr'] : [];
        $ratesArr = isset($in['ratesArr']) && is_array($in['ratesArr']) ? $in['ratesArr'] : [];

        if (!$roomsArr && !$ratesArr) {
            $this->errors(408);
        }

        $all = $this->matchingAll();
        $hotel = isset($all[$this->hotelId]) && is_array($all[$this->hotelId]) ? $all[$this->hotelId] : [];
        $hotel['hid'] = isset($in['hid']) ? (string) $in['hid'] : (isset($hotel['hid']) ? $hotel['hid'] : '');
        $hotel['rooms'] = isset($hotel['rooms']) && is_array($hotel['rooms']) ? $hotel['rooms'] : [];
        $hotel['rates'] = isset($hotel['rates']) && is_array($hotel['rates']) ? $hotel['rates'] : [];

        $roomMatching = [];
        foreach ($roomsArr as $row) {
            $idOta = isset($row['idOta']) ? (string) $row['idOta'] : '';
            $idInnBook = isset($row['idInnBook']) ? (string) $row['idInnBook'] : '';
            if (!isset($this->hotel['rooms'][$idOta])) {
                $roomMatching[$idInnBook] = ['status' => 'error', 'message' => 'Категория номера ID-' . $idOta . ' не найдена'];
                continue;
            }

            $hotel['rooms'][$idOta] = $idInnBook;
            $roomMatching[$idInnBook] = ['status' => 'success'];
        }

        $rateMatching = [];
        foreach ($ratesArr as $row) {
            $idOta = isset($row['idOta']) ? (string) $row['idOta'] : '';
            $idInnBook = isset($row['idInnBook']) ? (string) $row['idInnBook'] : '';
            if (!isset($this->hotel['rates'][$idOta])) {
                $rateMatching[$idInnBook] = ['status' => 'error', 'message' => 'Тариф ID-' . $idOta . ' не найден'];
                continue;
            }

            $hotel['rates'][$idOta] = $idInnBook;
            $rateMatching[$idInnBook] = ['status' => 'success'];
        }

        $all[$this->hotelId] = $hotel;
        $this->matchingSave($all);

        $this->dataRet([
            'status'         => 'ok',
            'room_matching'  => $roomMatching,
            'rates_matching' => $rateMatching,
        ]);
    }

    /**
     * updatePrice — загрузка цен.
     *
     * В рабочем варианте: $Mod->upprices($in['data']) — запись цен в ota.
     *
     * @param array $in
     */
    private function updatePrice($in)
    {
        if (empty($in['data']) || !is_array($in['data'])) {
            $this->errors(408);
        }

        $this->dataRet(['status' => 'ok']);
    }

    /**
     * availability — загрузка квоты (доступности).
     *
     * В рабочем варианте: $Mod->upAvail($in['data']).
     *
     * @param array $in
     */
    private function availability($in)
    {
        if (empty($in['data']) || !is_array($in['data'])) {
            $this->errors(408);
        }

        $this->dataRet(['status' => 'ok']);
    }

    /**
     * updateHotel — команда полной синхронизации отеля.
     *
     * В рабочем варианте: в очередь и обработка очереди.
     */
    private function updateHotel()
    {
        $this->dataRet(['status' => 'ok']);
    }

    /**
     * cancelIntegration — отключение интеграции.
     */
    /**
     * cancelIntegration — отключение интеграции: сбрасываем сопоставление отеля.
     *
     * В рабочем варианте: DELETE FROM sapostav_ota WHERE id_chanel = 2,
     * здесь — удаление записи отеля из MATCHING_FILE.
     */
    private function cancelIntegration()
    {
        $all = $this->matchingAll();
        if (isset($all[$this->hotelId])) {
            unset($all[$this->hotelId]);
            $this->matchingSave($all);
        }

        $this->dataRet(['status' => 'ok']);
    }

    /**
     * updateBooking — смена статуса брони.
     *
     * В рабочем варианте: $Mod->updateBookingStatusHotel($in['data']).
     *
     * @param array $in
     */
    private function updateBooking($in)
    {
        if (empty($in['data']) || !is_array($in['data'])) {
            $this->errors(408);
        }

        $this->dataRet(['status' => 'ok']);
    }

    /**
     * Логирует запрос с ответом, отдаёт JSON и завершает работу.
     *
     * @param mixed $data
     * @param int   $code HTTP-код ответа
     */
    private function dataRet($data, $code = 200)
    {
        $this->log($data, $code);

        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Пишет в LOG_FILE одну строку JSON: запрос и ответ на него.
     *
     * @param mixed $response
     * @param int   $code
     */
    private function log($response, $code)
    {
        $entry = [
            'time'     => date('c'),
            'ip'       => $this->request['ip'],
            'method'   => $this->request['method'],
            'action'   => isset($this->in['action']) ? $this->in['action'] : null,
            'http'     => $code,
            'request'  => $this->in,
            'response' => $response,
        ];

        @file_put_contents(
            LOG_FILE,
            json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Ответ с ошибкой: 403 — авторизация, 408 — некорректные данные,
     * 500 — не удалось записать сопоставление в MATCHING_FILE.
     *
     * @param int         $code
     * @param string|null $message
     */
    private function errors($code, $message = null)
    {
        $defaults = [
            403 => 'Authorisation Error',
            408 => 'incorrect data',
            500 => 'save error',
        ];

        $this->dataRet([
            'code'    => $code,
            'message' => $message !== null ? $message : (isset($defaults[$code]) ? $defaults[$code] : 'Error'),
        ], $code);
    }
}
