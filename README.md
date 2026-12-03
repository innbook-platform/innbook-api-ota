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

## License

MIT License

