# Inn-Book OTA API SDK

**Official SDKs and integration tools for the Inn-Book OTA API.**

Connect hotel management systems, online travel agencies (OTAs), booking platforms and external services to Inn-Book.

This repository provides SDKs, integration examples and reference implementations for different programming languages and communication protocols.

## Supported languages

| Language | Status |
|---|---|
| PHP | Available |
| Node.js | Planned |
| Python | Planned |

## Integration capabilities

### 1. OTA API Client

Connect external applications to Inn-Book.

- Retrieve hotel information
- Get room availability
- Get room rates and prices
- Create bookings
- Update booking status
- Process booking payments

### 2. OTA Gateway

Implement an API endpoint on your own server to integrate an external hotel management system with Inn-Book.

- API key authentication
- Hotel authentication
- Hotel, room and rate mapping
- Price synchronization
- Availability synchronization
- Hotel synchronization
- Booking status updates
- Integration management

### 3. TCP Socket Integration

Persistent TCP connection for real-time communication with Inn-Book OTA infrastructure.

- Socket authentication
- Connection monitoring
- Ping / Pong handling
- Persistent connection

## PHP SDK

The PHP implementation includes:

- API client examples
- Gateway reference implementation
- TCP socket client
- Console testing utilities

See the [PHP documentation](php/).

## API Documentation

Official API documentation:

https://inn-book.com/api2/ota/

## Getting Started

Choose your programming language and follow the corresponding installation and integration guide.

## Contributing

Contributions, improvements and additional language implementations are welcome.
## Socket API — Real-time Notifications

Inn-Book supports receiving real-time notifications through a persistent TCP/TLS socket connection.

### Connection

The connection can be established using any TCP/TLS client, for example:

- Node.js — `tls.connect()` or `net.connect()`
- PHP — `stream_socket_client()`
- Other programming languages with TCP/TLS support

**Socket server:**
```text
sockota.inn-book.com:44558
```

### Message Format

All messages are transmitted as JSON strings.

- One line contains one JSON object.
- Each message is terminated by a newline (`\n`).
- The notification payload format corresponds to the relevant methods of the Inn-Book REST API OTA.

### Authentication and Keepalive

After connecting, the client receives an authentication request and must respond with its API key.

The socket also supports keepalive messages:

- `auth` — authentication request
- `ping` — connection check
- `pong` — keepalive response

### Available Notifications

The socket delivers notifications corresponding to the following OTA API methods:

| Method | Description |
|---|---|
| `cancelIntegration` | Integration cancellation |
| `availability` | Availability and quota updates |
| `updatePrice` | Price updates |
| `updateHotel` | Hotel information updates |
| `updateBooking` | Booking updates and status changes |

### Automatic Notification Delivery Switching

Inn-Book automatically switches the notification delivery method when an OTA system establishes a socket connection.

- **HTTP mode:** notifications are delivered to the configured callback URL.
- **Socket mode:** notifications are delivered through the active socket connection instead of the callback URL.

When socket mode is active, notifications are no longer sent to the configured URL. The delivery method switches automatically; no additional configuration is required.

### REST API Compatibility

The Socket API is intended exclusively for receiving notifications from Inn-Book.

The REST API remains available and is used to:

- Retrieve detailed booking information.
- Retrieve hotel, room and rate information.
- Request availability and prices.
- Perform other supported API operations.

Socket notifications provide information about changes, while REST API methods can be used to retrieve additional details and manage data.
## Documentation
- [Official Website](https://inn-book.com)
- [Inn-Book OTA API — Extended Documentation](https://inn-book.com/api/ota)
- 
## License

MIT License

