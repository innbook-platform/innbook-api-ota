<?php
/**
 * Конфигурация Inn-Book SDK: ключ точки, статика отелей и пути к файлам.
 *
 * Подключается из index.php и console.php (define('INNBOOK_SDK', 1)),
 * прямой запрос к этому файлу ничего не отдаёт и ничего не делает.
 */

if (!defined('INNBOOK_SDK')) {
    exit;
}

/** Ключ, который Inn-Book передаёт в заголовке Authorization. */
const API_KEY = '';

/** Файл лога: одна строка — один запрос и ответ на него. */
const LOG_FILE = __DIR__ . '/innbook_sdk.log';

/**
 * Файл сопоставления: ID отеля => hid, номера и тарифы (id_ota => id_type_in_ota).
 * Пишется в createMatching, читается в get_rooms/getSap, чистится в cancelIntegration.
 */
const MATCHING_FILE = __DIR__ . '/innbook_matching.json';

/** Адрес API Inn-Book, куда console.php отправляет тестовые запросы. */
const API_URL = 'https://restota.inn-book.com/req/ota/v1';

/** Файл с id тестовых букингов: по ним updatebooking делает отмену и оплату. */
const BOOKINGS_FILE = __DIR__ . '/innbook_bookings.json';

/**
 * Статические данные отелей: ID отеля => отель.
 * auth — параметры авторизации, которые отель задал в ЛК Inn-Book
 * (набор ключ/значение произвольный; в примере hotelkey = 1111).
 * rooms — категории номеров отеля, rates — тарифы.
 */
const HOTELS = [
    '43450' => [
        'auth'  => ['hotelkey' => '1111'],
        'rooms'  => [
            49 => ['name' => 'Standard', 'seats' => 2],
            50 => ['name' => 'Superior', 'seats' => 2],
        ],
        'rates'  => [
            20 => ['name' => 'Невозвратный'],
            21 => ['name' => 'Гибкий'],
        ],
    ],
];
