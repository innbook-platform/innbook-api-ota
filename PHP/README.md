# Inn-Book OTA API — PHP

PHP examples and integration tools for connecting external hotel management systems, booking platforms and channel managers with the **Inn-Book OTA API**.

This directory contains PHP implementations and examples for working with the Inn-Book OTA API using REST requests and persistent TCP/TLS socket connections.

## Integration Components

### 1. REST API Client

A PHP client example for sending requests to the Inn-Book OTA API.

Supported operations:

- `hotelinfo` — retrieve hotel information.
- `availability` — retrieve availability data.
- `prices` — retrieve room rates.
- `booking` — retrieve booking information.
- `updatebooking` — update booking status.
- `updatebooking cancel` — cancel a booking.
- `updatebooking pay` — update payment information.

### 2. OTA Gateway

A reference implementation of an OTA Gateway in PHP.

The Gateway demonstrates how to receive requests from Inn-Book, authenticate integrations and process OTA operations.

Supported methods:

- `getConnect` — check connection availability.
- `getAuth` — authenticate the hotel.
- `get_rooms` — retrieve rooms, rates and mapping information.
- `createMatching` — save hotel, room and rate mappings.
- `updatePrice` — receive price updates.
- `availability` — receive availability updates.
- `updateHotel` — receive hotel synchronization requests.
- `cancelIntegration` — cancel the integration.
- `updateBooking` — receive booking status updates.

The Gateway example uses JSON configuration and file-based storage for mapping data and logs.

**Note:** Some Gateway methods are reference handlers and require implementation of the actual synchronization logic for a production integration.

### 3. Socket API Client

A PHP example for connecting to the Inn-Book real-time notification service.

**Server:**
```text
sockota.inn-book.com:44558
```

The connection uses a persistent TCP/TLS socket.

Features:

- API key authentication.
- Receiving JSON notifications.
- Newline-delimited JSON messages (one JSON object per line).
- Connection keepalive using `ping` / `pong`.

Socket notifications correspond to the methods of the Inn-Book REST API OTA.

When an OTA establishes a socket connection, Inn-Book automatically switches notification delivery from the configured callback URL to the active socket connection. Notifications are no longer sent to the URL while socket delivery is active.

The REST API remains available for retrieving detailed information and managing data.

## Requirements

- PHP 7.4 or newer.
- PHP cURL extension for REST API examples.
- PHP OpenSSL extension for TLS connections.
- Access to the Inn-Book OTA API.

## Configuration

Before running the examples, configure:

- API key.
- API endpoint URL.
- Hotel authentication parameters.
- Hotel, room and rate mappings.

Never commit real API keys, passwords or hotel credentials to a public repository.

## Documentation

- [Official Website](https://inn-book.com)
- [Inn-Book OTA API — Extended Documentation](https://inn-book.com/api/ota)

Inn-Book OTA API — REST API

Inn-Book OTA API — Extended Documentation

Repository

Inn-Book API OTA on GitHub

## License

MIT
