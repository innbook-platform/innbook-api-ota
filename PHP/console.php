<?php
/**
 * Консольный клиент API Inn-Book — без БД, всё выводится в консоль.
 *
 * Запуск (из каталога innbooksdk/php):
 *   php console.php hotelinfo               — данные отеля из Inn-Book (номера, тарифы, адрес)
 *   php console.php availability            — квота (доступность) по номерам
 *   php console.php prices                  — цены по тарифам и номерам
 *   php console.php booking                 — создание тестового букинга
 *   php console.php updatebooking cancel    — отмена случайного букинга из файла
 *                                             (после успешной отмены id удаляется из файла)
 *   php console.php updatebooking pay       — оплата случайного букинга из файла
 *
 * Что читает из файлов:
 *   config.php             — API_KEY (Authorization), API_URL, отель (HOTELS), пути к файлам;
 *   innbook_matching.json  — hid и сопоставление rooms/rates (id_ota => id_innbook);
 *   innbook_bookings.json  — id созданных букингов для cancel/pay (туда же дописываются).
 *
 * Даты всегда тестовые: заезд = сегодня + 1..10 дней, выезд = заезд + 1..5 дней.
 * Номер и тариф для букинга — случайные из сопоставления.
 *
 * Для локальной отладки адрес API можно подменить: INNBOOK_API_URL=http://127.0.0.1:8098
 */

if (PHP_SAPI !== 'cli') {
    exit('console.php запускается только из консоли');
}

define('INNBOOK_SDK', 1);
require_once __DIR__ . '/config.php';

$method = isset($argv[1]) ? strtolower(trim($argv[1])) : '';
$action = isset($argv[2]) ? strtolower(trim($argv[2])) : '';

$client = new innBookGet();
$client->run($method, $action);

/**
 * Тестовые запросы к API Inn-Book: только вывод в консоль, без БД.
 */
class innBookGet
{
    /** @var string ID отеля (ключ HOTELS). */
    private $hotelId = '';

    /** @var string ID отеля в Inn-Book (из сопоставления). */
    private $hid = '';

    /** @var array Сопоставление номеров: id_ota => id_innbook. */
    private $rooms = [];

    /** @var array Сопоставление тарифов: id_ota => id_innbook. */
    private $rates = [];

    public function __construct()
    {
        $this->loadHotel();
        $this->loadMatching();
    }

    /**
     * Отель берём из config.php (HOTELS); если отелей несколько — первый.
     */
    private function loadHotel()
    {
        $ids = array_keys(HOTELS);
        if (!$ids) {
            $this->fail('в HOTELS (config.php) нет ни одного отеля');
        }

        $this->hotelId = (string) reset($ids);
        $this->out('Отель: ' . $this->hotelId);
    }

    /**
     * hid и сопоставление номеров/тарифов — из MATCHING_FILE.
     */
    private function loadMatching()
    {
        $matching = [];
        if (is_file(MATCHING_FILE)) {
            $matching = json_decode((string) file_get_contents(MATCHING_FILE), true);
        }

        $hotel = isset($matching[$this->hotelId]) && is_array($matching[$this->hotelId]) ? $matching[$this->hotelId] : [];
        $this->hid = isset($hotel['hid']) ? (string) $hotel['hid'] : '';
        $this->rooms = isset($hotel['rooms']) && is_array($hotel['rooms']) ? $hotel['rooms'] : [];
        $this->rates = isset($hotel['rates']) && is_array($hotel['rates']) ? $hotel['rates'] : [];

        if ($this->hid === '' || !$this->rooms || !$this->rates) {
            $this->fail('нет сопоставления отеля ' . $this->hotelId . ' в ' . MATCHING_FILE . ' — сначала вызовите createMatching');
        }

        $this->out('hid: ' . $this->hid);
        $this->out('Номера: ' . implode(', ', $this->rooms));
        $this->out('Тарифы: ' . implode(', ', $this->rates));
    }

    /**
     * Тестовые даты запроса: заезд сегодня +1..10 дней, выезд заезд +1..5 дней.
     *
     * @return array [date_start, date_stop, ночей]
     */
    private function testDates()
    {
        $start = time() + mt_rand(1, 10) * 86400;
        $nights = mt_rand(1, 5);

        return [date('Y-m-d', $start), date('Y-m-d', $start + $nights * 86400), $nights];
    }

    /**
     * hotelinfo: данные отеля из Inn-Book (номера, тарифы, адрес и т.п.).
     */
    public function hotelinfo()
    {
        $this->send('/hotelinfo', []);
    }

    /**
     * availability: квота по номерам отеля на тестовые даты.
     */
    public function availability()
    {
        list($dateStart, $dateStop) = $this->testDates();

        $this->send('/availability', [
            'roomtypes'  => array_values($this->rooms),
            'date_start' => $dateStart,
            'date_stop'  => $dateStop,
        ]);
    }

    /**
     * prices: цены по тарифам и номерам отеля на тестовые даты.
     */
    public function prices()
    {
        list($dateStart, $dateStop) = $this->testDates();

        $this->send('/prices', [
            'rates'      => array_values($this->rates),
            'roomtypes'  => array_values($this->rooms),
            'date_start' => $dateStart,
            'date_stop'  => $dateStop,
        ]);
    }

    /**
     * booking: тестовый букинг на случайный номер и тариф из сопоставления.
     */
    public function booking()
    {
        list($dateStart, $dateStop, $nights) = $this->testDates();
        $room = $this->randomRoom();
        $rateId = $this->randomRate();
        $cost = mt_rand(2500, 9000);
        $invoice = 'TEST-' . date('di') . '-' . mt_rand(100, 999);

        $prices = [];
        foreach ($this->nights($dateStart, $dateStop) as $date) {
            $prices[] = ['date' => $date, 'cost' => $cost];
        }

        $this->out('Номер: ' . $room['idOta'] . ' => ' . $room['idInnBook'] . ', тариф: ' . $rateId);
        $this->out('Даты: ' . $dateStart . ' .. ' . $dateStop . ' (' . $nights . ' ноч.), цена/ночь: ' . $cost);

        $response = $this->send('/booking', [
            'personalData' => [
                'fname'   => 'Тест',
                'lname'   => 'Тестов',
                'email'   => 'test@ota.ru',
                'phone'   => '+79000000000',
                'comment' => 'SDK test booking',
            ],
            'rooms' => [[
                'invoice'      => $invoice,
                'dates'        => ['dateStart' => $dateStart, 'dateEnd' => $dateStop],
                'guests'       => ['adults' => $room['seats'], 'childs' => 0],
                'timeCheckIn'  => ['hours' => '14', 'minutes' => '00'],
                'guestInfo'    => ['fname' => 'Тест', 'lname' => 'Тестов', 'patronimic' => ''],
                'variantSeats' => $room['seats'],
                'rates_id'     => $rateId,
                'costItog'     => $cost * $nights,
                'rooms_cat_id' => $room['idInnBook'],
                'PricesDey'    => $prices,
            ]],
        ]);

        $this->saveBookings($response);
    }

    /**
     * Случайный номер из сопоставления + мест из статики отеля.
     *
     * @return array ['idOta' => ..., 'idInnBook' => ..., 'seats' => ...]
     */
    private function randomRoom()
    {
        $idOta = $this->randomKey($this->rooms);
        $rooms = HOTELS[$this->hotelId]['rooms'];
        $seats = isset($rooms[$idOta]['seats']) ? (int) $rooms[$idOta]['seats'] : 2;

        return ['idOta' => $idOta, 'idInnBook' => $this->rooms[$idOta], 'seats' => $seats];
    }

    /**
     * Случайный тариф из сопоставления.
     *
     * @return string
     */
    private function randomRate()
    {
        return $this->rates[$this->randomKey($this->rates)];
    }

    /**
     * Случайный ключ массива сопоставления.
     *
     * @param array $map
     * @return int|string
     */
    private function randomKey($map)
    {
        $keys = array_keys($map);

        return $keys[mt_rand(0, count($keys) - 1)];
    }

    /**
     * Даты ночей проживания (без даты выезда).
     *
     * @param string $from
     * @param string $to
     * @return array
     */
    private function nights($from, $to)
    {
        $dates = [];
        $current = strtotime($from);
        $last = strtotime($to);

        while ($current < $last) {
            $dates[] = date('Y-m-d', $current);
            $current += 86400;
        }

        return $dates;
    }

    /**
     * updatebooking: отмена или оплата случайного букинга из BOOKINGS_FILE.
     *
     * @param string $action cancel|pay
     */
    public function updateBooking($action)
    {
        if ($action !== 'cancel' && $action !== 'pay') {
            $this->fail('укажите действие: php console.php updatebooking cancel | pay');
        }

        $invoices = $this->bookings();
        if (!$invoices) {
            $this->fail('нет букингов в ' . BOOKINGS_FILE . ' — сначала выполните: php console.php booking');
        }

        $invoice = $invoices[array_rand($invoices)];
        $this->out('Букинг: ' . $invoice);

        if ($action === 'cancel') {
            $data = ['invoice' => $invoice, 'type' => 'update_status', 'status' => 'cancel'];
        } else {
            $data = [
                'invoice' => $invoice,
                'type'    => 'new_pay',
                'pay'     => ['orderid' => (string) mt_rand(1000, 9999), 'payment' => mt_rand(1000, 20000)],
            ];
        }

        $response = $this->send('/updatebooking', $data);

        if ($action === 'cancel') {
            $this->removeBooking($invoice, $response);
        }
    }

    /**
     * Сохранённые id букингов.
     *
     * @return array
     */
    private function bookings()
    {
        if (!is_file(BOOKINGS_FILE)) {
            return [];
        }

        $list = json_decode((string) file_get_contents(BOOKINGS_FILE), true);

        return is_array($list) ? array_values(array_filter($list, 'is_scalar')) : [];
    }

    /**
     * Дописывает id букингов из ответа Inn-Book в BOOKINGS_FILE.
     *
     * @param array $response
     */
    private function saveBookings($response)
    {
        $ids = [];
        if (isset($response['booking']) && is_array($response['booking'])) {
            foreach ($response['booking'] as $item) {
                foreach (['invoice', 'id'] as $field) {
                    if (!empty($item[$field])) {
                        $ids[] = (string) $item[$field];
                    }
                }
            }
        }
        if (!$ids && !empty($response['invoice'])) {
            $ids[] = (string) $response['invoice'];
        }
        if (!$ids) {
            $this->out('В ответе нет id букинга — в ' . BOOKINGS_FILE . ' ничего не записано');
            return;
        }

        $list = $this->bookings();
        foreach ($ids as $id) {
            if (!in_array($id, $list, true)) {
                $list[] = $id;
            }
        }

        $this->writeBookings($list);
        $this->out('ID букингов в ' . BOOKINGS_FILE . ': ' . implode(', ', $ids));
    }

    /**
     * Убирает отменённый букинг из BOOKINGS_FILE, чтобы не отменять его повторно.
     *
     * @param string $invoice
     * @param array  $response ответ Inn-Book
     */
    private function removeBooking($invoice, $response)
    {
        if (isset($response['status']) && $response['status'] === 'error') {
            $this->out('Отмена не подтверждена — ' . $invoice . ' оставлен в ' . BOOKINGS_FILE);
            return;
        }

        $list = [];
        foreach ($this->bookings() as $id) {
            if ((string) $id !== (string) $invoice) {
                $list[] = $id;
            }
        }

        $this->writeBookings($list);
        $this->out('Удалён из ' . BOOKINGS_FILE . ': ' . $invoice);
    }

    /**
     * Записывает список id букингов в BOOKINGS_FILE.
     *
     * @param array $list
     */
    private function writeBookings($list)
    {
        $json = json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (@file_put_contents(BOOKINGS_FILE, $json . PHP_EOL, LOCK_EX) === false) {
            $this->fail('не удалось записать ' . BOOKINGS_FILE);
        }
    }

    /**
     * POST в API Inn-Book. Печатает запрос и ответ в консоль.
     *
     * @param string $path
     * @param array  $data
     * @return array Декодированный ответ
     */
    private function send($path, $data)
    {
        $data['hid'] = $this->hid;
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $url = getenv('INNBOOK_API_URL');
        $url = rtrim($url ? $url : API_URL, '/');

        $this->out('POST ' . $url . $path);
        $this->out('Запрос: ' . $json);

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: ' . API_KEY],
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_URL            => $url . $path,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            $this->fail('ошибка cURL: ' . $error);
        }


        $decoded = json_decode($response, true);

        $this->out('Ответ: ',$decoded);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Роутинг консольных методов.
     *
     * @param string $method
     * @param string $action
     */
    public function run($method, $action)
    {
        switch ($method) {
            case 'hotelinfo':
                $this->hotelinfo();
                break;
            case 'availability':
                $this->availability();
                break;
            case 'prices':
                $this->prices();
                break;
            case 'booking':
                $this->booking();
                break;
            case 'updatebooking':
                $this->updateBooking($action);
                break;
            default:
                $this->usage();
        }

        $this->out('Готово');
    }

    /**
     * Справка по командам.
     */
    private function usage()
    {
        $this->out('Inn-Book API — консольные тестовые запросы:');
        $this->out('  php console.php hotelinfo');
        $this->out('  php console.php availability');
        $this->out('  php console.php prices');
        $this->out('  php console.php booking');
        $this->out('  php console.php updatebooking cancel');
        $this->out('  php console.php updatebooking pay');

        exit(1);
    }

    /**
     * Вывод в консоль.
     *
     * @param string $message
     */
    private function out($message,$arr = [])
    {
        echo $message . PHP_EOL;
        if($arr){
            print "<pre>";
            print_r($arr);
            print "</pre>";          
        }      
    }

    /**
     * Ошибка: сообщение и выход с кодом 1.
     *
     * @param string $message
     */
    private function fail($message)
    {
        echo 'ОШИБКА: ' . $message . PHP_EOL;
        exit(1);
    }
}
