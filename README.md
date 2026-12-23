# Isolated PHP SQL Injection Seminar Lab

> **Safety Notice:** This lab is strictly for local, offline educational demonstration using synthetic dummy data. The Docker bridge network (`labnet`) uses `internal: true`, so containers have no internet or LAN exposure and bind no host ports.

## Architecture

All containers share an isolated subnet (`172.28.0.0/24`) so each role has a distinct IP address in Wireshark:

| Service | IP Address | Role |
| :--- | :--- | :--- |
| `server-vuln` | `172.28.0.10` | PHP 8.2 + SQLite API using **string interpolation** and verbose DB errors |
| `server-safe` | `172.28.0.11` | PHP 8.2 + SQLite API using **allowlist validation + PDO prepared statements** and generic errors |
| `client` | `172.28.0.20` | Benign client sending authorized dummy catalog requests every 3 seconds |
| `sqli-test` | `172.28.0.30` | On-demand test runner (`manual` profile) sending identical malformed/SQLi inputs to both servers |
| `capture-vuln` | shares `server-vuln` netns | Records HTTP traffic on `server-vuln` to `./captures/vuln.pcap` |
| `capture-safe` | shares `server-safe` netns | Records HTTP traffic on `server-safe` to `./captures/safe.pcap` |

## Prerequisites

- Docker Desktop running (Linux containers mode)
- Wireshark (for opening `./captures/vuln.pcap` and `./captures/safe.pcap`)

## How to Run (Reproducible Capture Workflow)

1. **Start the servers, benign client, and packet captures:**
   ```powershell
   docker compose up -d --build
   ```
   Wait about 10–15 seconds so the `.pcap` files contain clean baseline benign traffic (`172.28.0.20`).

2. **Trigger the SQL injection comparison script:**
   ```powershell
   docker compose --profile manual run --rm sqli-test
   ```
   This sends three test cases from `172.28.0.30` to **both** servers:
   - Valid input (`books`)
   - Malformed quote (`books'`) — triggers a raw SQLite syntax error on `server-vuln` vs. `400 Bad Request` on `server-safe`
   - Boolean tautology (`' OR '1'='1`) — leaks the two restricted dummy records (`is_public = 0`) on `server-vuln` vs. `400 Bad Request` on `server-safe`

3. **Wait a few seconds, then stop the lab (flushes captures cleanly):**
   ```powershell
   docker compose down
   ```

## Inspecting in Wireshark

Open `./captures/vuln.pcap` and `./captures/safe.pcap` in Wireshark.

### Useful Display Filters

| Purpose | Wireshark Filter |
| :--- | :--- |
| All HTTP requests and responses | `http` |
| Benign background traffic only | `http && ip.addr == 172.28.0.20` |
| Untrusted test traffic only | `http && ip.addr == 172.28.0.30` |
| Server error responses (verbose leaks) | `http.response.code >= 400` |
| Filter by URL-encoded SQL test input | `http.request.uri contains "OR"` |

Right-click any packet from `172.28.0.30` and choose **Follow → HTTP Stream** to capture a clean side-by-side request/response screenshot for your seminar paper.

## Prevention Takeaways (Mirrored in `server-safe`)

1. **Parameterized queries (prepared statements):** Keep SQL structure separate from user-supplied data (`$pdo->prepare(...)` + bound parameters).
2. **Input validation (allowlisting):** Restrict parameters with known fixed values (like `category`) to an explicit list.
3. **Generic error handling:** Never return raw database errors or executed SQL strings to clients; log details server-side.
4. **Least privilege & data separation:** Enforce authorization (`is_public = 1`) with parameterized queries and avoid storing restricted records alongside unauthenticated public views where avoidable.
5. **Transport security (TLS/HTTPS):** This lab intentionally uses plain HTTP so payloads are readable in Wireshark. Production APIs must use HTTPS to prevent passive interception and tampering.
