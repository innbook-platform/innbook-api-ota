# Inn-Book OTA API — PHP

PHP integration examples for connecting external hotel management systems and OTA platforms with Inn-Book.

This directory contains two independent examples demonstrating both directions of integration:

1. **OTA Endpoint (`index.php`)** — receives requests and notifications from Inn-Book.
2. **API Client (`console.php`)** — sends requests to Inn-Book and retrieves hotel and booking data.

## 1. OTA Endpoint — index.php

`index.php` is an example of an endpoint that must be deployed on the OTA partner's server.

After deployment, the endpoint URL is specified in the integration settings. Inn-Book sends requests to this URL, and the PHP script receives and processes them.

All incoming requests and responses are recorded in a log file, making it easier to debug and monitor the integration.

### Supported actions

| Action | Description |
|---|---|
| `getConnect` | Checks whether the endpoint is available. |
| `getAuth` | Authenticates the hotel using credentials configured in the Inn-Book personal account. |

### Hotel authentication example

Inn-Book sends the hotel's authentication parameters:

```json
{
  "action": "getAuth",
  "auth": {
    "hotelkey": "1111"
  }
}
```

The example endpoint checks the received parameters against the hotel credentials specified in its configuration:

```php
'auth' => [
    'hotelkey' => '1111'
]
```

This demonstrates how an OTA partner can verify that the hotel is authorized to work with its system.

**Important:** The credentials in this example are test values. Replace them with the actual authentication parameters required by your integration.

### Deployment

1. Copy `index.php` and the configuration file to your server.
2. Configure the required authentication parameters.
3. Configure the log file path and access permissions.
4. Make the endpoint accessible over HTTP/HTTPS.
5. Specify the endpoint URL in the Inn-Book integration settings.

The endpoint is intended to run on your server and receive requests from Inn-Book.

## 2. Inn-Book API Client — console.php

`console.php` is a small PHP client demonstrating how to work with the Inn-Book REST API.

It contains examples of the API methods and uses the same configuration file for API credentials, endpoint URL and hotel data.

The client is intended to be launched from the command line. It demonstrates how an external system can request information from Inn-Book and perform booking operations.

### Available commands

```bash
php console.php hotelinfo
php console.php availability
php console.php prices
php console.php booking
php console.php updatebooking cancel
php console.php updatebooking pay
```

### What the example demonstrates

- Retrieving hotel information.
- Retrieving room availability.
- Retrieving room prices.
- Receiving booking information.
- Updating booking payment information.
- Cancelling a booking.

The example can generate test data and create a random test booking. Its identifier is saved locally so that subsequent commands can perform operations on that booking, including payment updates and cancellation.

This makes it possible to test the API without implementing a complete OTA integration.

## Configuration

Both examples use configuration data from the same configuration file.

Configure your API key, API URL and hotel parameters before running the examples.

Do not publish real API keys, passwords or private hotel credentials in a public repository.

## Integration Workflow

The two examples demonstrate different parts of the integration:

**Receiving requests from Inn-Book:**

```text
Inn-Book
   |
   | HTTP request
   v
Your OTA endpoint (index.php)
   |
   v
Request processing and logging
```

**Requesting data from Inn-Book:**

```text
Your system
   |
   | REST API request
   v
console.php (example client)
   |
   v
Inn-Book API
   |
   v
Hotel and booking data
```

`index.php` and `console.php` are independent examples. You do not need to deploy `console.php` to make your OTA endpoint work.

## Documentation

- [Inn-Book OTA API — REST API](https://inn-book.com/api/ota)
- [Inn-Book OTA API — Extended Documentation](https://inn-book.com/api2/ota/)

## Repository

[Inn-Book API OTA — GitHub](https://github.com/innbook-platform/innbook-api-ota)

## License

MIT

